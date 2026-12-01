<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Invoice extends PS_Controller
{
  public $menu_code = 'ICODIV';
	public $menu_group_code = 'IC';
  public $menu_sub_group_code = 'PICKPACK';
	public $title = 'รายการเปิดบิลแล้ว';
  public $segment = 4;
  
  public function __construct()
  {
    parent::__construct();
    $this->home = base_url().'inventory/invoice';
    $this->load->model('inventory/invoice_model');
    $this->load->model('orders/orders_model');
    $this->load->model('masters/customers_model');
    $this->load->model('inventory/delivery_order_model');
    $this->load->model('masters/zone_model');
    $this->load->model('masters/sender_model');
    $this->load->helper('order');
    $this->load->helper('channels');
    $this->load->helper('payment_method');
    $this->load->helper('warehouse');
  }


  public function index()
  {
    $filter = array(
      'code' => get_filter('code', 'ic_code', ''),
      'reference' => get_filter('reference', 'ic_reference', ''),
      'customer' => get_filter('customer', 'ic_customer', ''),
      'user' => get_filter('user', 'ic_user', 'all'),
      'role' => get_filter('role', 'ic_role', 'all'),
      'channels' => get_filter('channels', 'ic_channels', 'all'),
      'shop_id' => get_filter('shop_id', 'ic_shop_id', 'all'),
      'from_date' => get_filter('from_date', 'ic_from_date', ''),
      'to_date' => get_filter('to_date', 'ic_to_date', ''),
      'ship_from_date' => get_filter('ship_from_date', 'ic_ship_from_date', ''),
      'ship_to_date' => get_filter('ship_to_date', 'ic_ship_to_date', ''),
      'order_by'   => get_filter('order_by', 'ic_order_by', ''),
      'sort_by' => get_filter('sort_by', 'ic_sort_by', ''),
      'is_valid' => get_filter('is_valid', 'ic_valid', 'all'),
      'warehouse' => get_filter('warehouse', 'ic_warehouse', 'all'),
			'is_exported' => get_filter('is_exported', 'ic_is_exported', 'all'),
      'sap_status' => get_filter('sap_status', 'ic_sap_status', 'all'),
      'range' => get_filter('range', 'ic_range', '')
    );
		
		$perpage = get_rows();		
		$rows = $this->delivery_order_model->count_rows($filter, 8);		
		$filter['orders'] = $this->delivery_order_model->get_list($filter, $perpage, $this->uri->segment($this->segment), 8);
		$init = pagination_config($this->home.'/index/', $rows, $perpage, $this->segment);
		$this->pagination->initialize($init);
    $this->load->view('inventory/order_closed/closed_list', $filter);
  }

  public function view_detail($code)
  {
    $this->load->model('inventory/qc_model');
    $this->load->helper('order');
    $this->load->helper('discount');

    $approve_view = isset($_GET['approve_view']) ? TRUE : NULL;
    $order = $this->orders_model->get($code);
    $order->customer_name = empty($order->customer_name) ? $this->customers_model->get_name($order->customer_code) : $order->customer_name;
    $order->zone_name = empty($order->zone_code) ? NULL : $this->zone_model->get_name($order->zone_code);
    $order->is_received = $order->role == 'N' ? $this->invoice_model->is_received($order->code) : NULL;
    $order->warehouse_name = warehouse_name($order->warehouse_code);
    $order->channels_name = channels_name($order->channels_code);
    $order->payment_name = payment_name($order->payment_code);
    $order->sender_name = $this->sender_model->get_name($order->id_sender);

    $details = $this->invoice_model->get_billed_detail($code);
    $box_list = $this->qc_model->get_box_list($code);
    $ds['order'] = $order;
    $ds['details'] = $details;
    $ds['box_list'] = $box_list;
    $ds['approve_view'] = $approve_view;
    $this->load->view('inventory/order_closed/closed_detail', $ds);
  }


  public function confirm_receipted($code)
  {
    $sc = TRUE;     

    if( ! empty($code))
    {
      $order = $this->orders_model->get($code);

      if(! empty($order))
      {
        if($order->role == 'C')
        {
          $arr = array(
            'is_valid' => 1,
            'confirm_by' => $this->_user->uname,
            'confirm_date' => now()
          );

          if(! $this->orders_model->update($code, $arr))
          {
            $sc = FALSE;
            set_error('update');
          }
        }

        if($order->role == 'N')
        {
          $this->load->model('inventory/transfer_model');
          //--- check ว่ามีเลขที่เอกสารนี้ใน transfer draft หรือไม่
          $draft = $this->transfer_model->get_transfer_draft($code);

          if (!empty($draft))
          {
            if (empty($draft->F_Receipt) or $draft->F_Receipt == 'N' or $draft->F_Receipt == 'D')
            {
              //---- ยืนยันรับสินค้า
              if ($this->transfer_model->confirm_draft_receipted($draft->DocEntry))
              {
                $arr = array(
                  'is_valid' => 1,
                  'confirm_by' => $this->_user->uname,
                  'confirm_date' => now()
                );

                $this->orders_model->update($code, $arr);
              }
              else
              {
                $sc = FALSE;
                $this->error = "ยืนยันการรับสินค้าใน Transfer Draft ไม่สำเร็จ";
              }
            }
            else
            {
              $sc = FALSE;
              $this->error = "เอกสารถูกยืนยันไปแล้ว";
            }
          }
          else
          {
            $sc = FALSE;
            $this->error = "ไม่พบเอกสาร Transfer draft";
          }
        }
      }
      else
      {
        $sc = FALSE;
        set_error('not_found');
      }      
    }
    else
    {
      $sc = FALSE;
      set_error('required');
    }    

    $this->_response($sc);
  }



  public function print_order($code, $barcode = '')
  {
    $this->load->model('masters/products_model');
    $this->load->library('printer');
    $order = $this->orders_model->get($code);
    $order->customer_name = $this->customers_model->get_name($order->customer_code);
    $details = $this->invoice_model->get_sum_details($code); //--- รายการที่มีการบันทึกขายไป

    if(!empty($details))
    {
      foreach($details as $rs)
      {
        $rs->barcode = $this->products_model->get_barcode($rs->product_code);
      }
    }

    $ds['order'] = $order;
    $ds['details'] = $details;
    $ds['is_barcode'] = $barcode != '' ? TRUE : FALSE;
    $this->load->view('print/print_invoice', $ds);
  }


  public function export_shopee_template()
  {    
    $code = $this->input->post('code');
    $token = $this->input->post('token');
    $whs = "shopee"; //-- Shopee fulfillment code

    if(! empty($code))
    {
      $this->load->model('inventory/qc_model');
      $this->load->model('masters/products_model');
      $packedItems = $this->qc_model->get_packed_items($code);

      $cols = [];
      $limit = 1004;
      
      for($i = 5; $i <= $limit; $i++)
      {
        $cols[] = $this->excelColumn($i);
      }

      $this->load->library('excel');                  
      $sheet = $this->excel->getActiveSheet();
      $sheet->setTitle('Packed Quantity');
      $sheet->getColumnDimension('A')->setWidth(30);
      $sheet->getColumnDimension('B')->setWidth(30);
      $sheet->getColumnDimension('C')->setWidth(30);
      $sheet->getColumnDimension('D')->setWidth(10);
      
      $sheet->setCellValue('A1', 'Please note: You can have up to 1000 cartons in 1 Inbound Request. Please also confirm with Ops if you can have multiple SKUs in 1 carton.');
      $sheet->setCellValue('A2', 'Product Name'); // leave an empty row after the note
      $sheet->setCellValue('B2', 'Variations');
      $sheet->setCellValue('C2', 'Warehouse SKU ID');
      $sheet->setCellValue('D2', 'Qty');

      $row = 2;
      $no = 1;
     
      foreach($cols as $col)
      {        
        $sheet->setCellValue($col.$row, 'Carton #'.$no);
        $no++;
      }

      $row++;

      if( ! empty($packedItems))
      {        
        foreach($packedItems as $item)
        {
          $pd = $this->products_model->get_mapping_item($item->product_code, $whs);

          if( ! empty($pd))
          {
            $sheet->setCellValue("A{$row}", $pd->sku_name);
            $sheet->setCellValue("B{$row}", $pd->variations_name);
            $sheet->setCellValue("C{$row}", $pd->sku_id);
            $sheet->setCellValue("D{$row}", $item->qty);

            $boxes = $this->qc_model->get_boxes_by_product($item->order_code, $item->product_code);

            if( ! empty($boxes))
            {
              $colIndex = 0; // start from column E

              foreach($boxes as $box)
              {
                $sheet->setCellValue($cols[$colIndex].$row, $box->qty);
                $colIndex++;
              }
            }

            $row++;
          }
        }
      }

      $worksheet = new PHPExcel_Worksheet($this->excel, 'Dimension & Weight');
      $this->excel->addSheet($worksheet, 1);
      $this->excel->setActiveSheetIndex(1);
      $sheet = $this->excel->getActiveSheet();            
      $sheet->setCellValue('A1', 'Please note: You can have up to 1000 cartons in 1 Inbound Request.');
      $cols = [];
      $row = 2;

      for($i = 2; $i <= $limit; $i++)
      {
        $col = $this->excelColumn($i);
        $cols[] = $col;
        $sheet->setCellValue($col.$row, 'Carton #'.($i-1));
      }

      $row++;
      $sheet->setCellValue('A3', 'Length');
      $sheet->setCellValue('A4', 'Width');
      $sheet->setCellValue('A5', 'Height');
      $sheet->setCellValue('A6', 'Weight');

      $boxes = $this->qc_model->get_boxes_attributes($code);

      if( ! empty($boxes))
      {
        $boxIndex = 2;

        foreach($boxes as $box)
        {
          $sheet->setCellValue($cols[$boxIndex-2].'3', $box->length);
          $sheet->setCellValue($cols[$boxIndex-2].'4', $box->width);
          $sheet->setCellValue($cols[$boxIndex-2].'5', $box->height);
          $sheet->setCellValue($cols[$boxIndex-2].'6', $box->weight);
          $boxIndex++;
        }
      }
    }

    $this->excel->setActiveSheetIndex(0);
    setToken($token);
    $fileName = "WT-Shopee-import-template.xlsx";
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="'.$fileName.'"');
    header('Cache-Control: max-age=0');
    $writer = PHPExcel_IOFactory::createWriter($this->excel, 'Excel2007');
    $writer->save('php://output');        
  }

  public function excelColumn($num)
  {
    $col = '';

    while ($num > 0)
    {
      $num--;
      $col = chr(65 + ($num % 26)) . $col;
      $num = intval($num / 26);
    }

    return $col;
  }

  public function clear_filter()
  {
    $filter = array(
      'ic_code',
      'ic_reference',
      'ic_customer',
      'ic_user',
      'ic_role',
      'ic_channels',
      'ic_range',
      'ic_shop_id',
      'ic_from_date',
      'ic_to_date',
      'ic_ship_from_date',
      'ic_ship_to_date',
      'ic_order_by',
      'ic_sort_by',
      'ic_valid',
      'ic_warehouse',
			'ic_is_exported',
      'ic_sap_status'
    );
    clear_filter($filter);
  }
}
