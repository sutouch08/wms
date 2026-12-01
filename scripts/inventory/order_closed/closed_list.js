
$("#fromDate").datepicker({
  dateFormat:'dd-mm-yy',
  onClose:function(sd){
    $("#toDate").datepicker('option', 'minDate', sd);
  }
});


$("#toDate").datepicker({
  dateFormat:'dd-mm-yy',
  onClose:function(sd){
    $("#fromDate").datepicker('option', 'maxDate', sd);
  }
});


$("#shipFromDate").datepicker({
  dateFormat:'dd-mm-yy',
  onClose:function(sd){
    $("#shipToDate").datepicker('option', 'minDate', sd);
  }
});


$("#shipToDate").datepicker({
  dateFormat:'dd-mm-yy',
  onClose:function(sd){
    $("#shipFromDate").datepicker('option', 'maxDate', sd);
  }
});


function exportShopeeTemplate(code) {
  let url = `${HOME}export_shopee_template`;
  let token = genUid();
  let fm = $('#shopeeForm');
  fm.attr('action', url);
  $('#code').val(code);
  $('#token').val(token);
  get_download(token);
  fm.submit();
}

