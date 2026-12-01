<div class="modal fade" id="upload-modal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
  <div class="modal-dialog" style="width:500px;">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
        <h4 class="modal-title">Import Items</h4>
      </div>
      <div class="modal-body">
        <form id="upload-form" name="upload-form" method="post" enctype="multipart/form-data">
          <div class="row">
            <div class="col-sm-9">
              <button type="button" class="btn btn-sm btn-primary btn-block" id="show-file-name" onclick="getFile()">กรุณาเลือกไฟล์ Excel</button>
            </div>

            <div class="col-sm-3">
              <button type="button" class="btn btn-sm btn-info" onclick="uploadfile()"><i class="fa fa-cloud-upload"></i> นำเข้า</button>
            </div>
          </div>
          <input type="file" class="hide" name="uploadFile" id="uploadFile" accept=".xlsx" />
          <input type="hidden" name="555" />
        </form>
      </div>
      <div class="modal-footer">

      </div>
    </div>
  </div>
</div>


<script>
  function getUploadFile() {
    $('#upload-modal').modal('show');
  }


  function getFile() {
    $('#uploadFile').click();
  }


  $("#uploadFile").change(function() {
    if ($(this).val() != '') {
      var file = this.files[0];
      var name = file.name;
      var type = file.type;
      var size = file.size;

      if (size > 5000000) {
        swal("ขนาดไฟล์ใหญ่เกินไป", "ไฟล์แนบต้องมีขนาดไม่เกิน 5 MB", "error");
        $(this).val('');
        return false;
      }

      $('#show-file-name').text(name);
    }
  });


  function uploadfile() {
    $('#upload-modal').modal('hide');

    let file = $("#uploadFile")[0].files[0];
    let fd = new FormData();
    fd.append('uploadFile', file);
    if (file !== '') {
      load_in();
      $.ajax({
        url: `${HOME}import_items`,
        type: "POST",
        cache: "false",
        data: fd,
        processData: false,
        contentType: false,
        success: function(rs) {
          load_out();
          
          if (rs.trim() === 'success') {
            showSuccess('นำเข้าเรียบร้อยแล้ว');

            setTimeout(function() {
              window.location.reload();
            }, 1200);
          } 
          else {
            showError(rs);
          }
        },
        error: function(rs) {
          showError(rs);
        }
      });
    }
  }
</script>

<div class="modal fade" id="mapping-modal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
  <div class="modal-dialog" style="width:500px;">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
        <h4 class="modal-title">Import Fulfillment Mapping</h4>
      </div>
      <div class="modal-body">
        <form id="mapping-form" method="post" enctype="multipart/form-data">
          <div class="row">
            <div class="col-sm-9">
              <button type="button" class="btn btn-sm btn-primary btn-block" id="show-mapping-file-name" onclick="selectMappingFile()">Select Mapping Template</button>
            </div>

            <div class="col-sm-3">
              <button type="button" class="btn btn-sm btn-info" onclick="uploadMappingFile()"><i class="fa fa-cloud-upload"></i> นำเข้า</button>
            </div>
          </div>
          <input type="file" class="hide" name="mappingFile" id="mappingFile" accept=".xlsx" />
          <input type="hidden" name="mapping" />
        </form>
      </div>
      <div class="modal-footer">

      </div>
    </div>
  </div>
</div>

<script>  
  function getMappingFile() {
    $('#mapping-modal').modal('show');
  }

  function selectMappingFile() {
    $('#mappingFile').click();
  }
  

  $("#mappingFile").change(function() {
    if ($(this).val() != '') {
      var file = this.files[0];
      var name = file.name;
      var type = file.type;
      var size = file.size;

      if (size > 5000000) {
        swal("ขนาดไฟล์ใหญ่เกินไป", "ไฟล์แนบต้องมีขนาดไม่เกิน 5 MB", "error");
        $(this).val('');
        return false;
      }

      $('#show-mapping-file-name').text(name);
    }
  });


  function uploadMappingFile() {
    $('#mapping-modal').modal('hide');
    let file = $("#mappingFile")[0].files[0];
    let fd = new FormData();
    fd.append('mappingFile', file);

    if (file !== '') {
      load_in();

      $.ajax({
        url: `${HOME}import_mapping_items`,
        type: "POST",
        cache: "false",
        data: fd,
        processData: false,
        contentType: false,
        success: function(rs) {
          load_out();
          
          if (rs.trim() === 'success') {
            showSuccess('นำเข้าเรียบร้อยแล้ว');

            setTimeout(function() {
              window.location.reload();
            }, 1200);
          } 
          else {
            showError(rs);
          }
        },
        error:function(rs) {
          showError(rs);
        }
      });
    }
  }
</script>