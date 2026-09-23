<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');
$errors="";
$succes = "";
$fillmessage="";
$uid=$_SESSION['id'];
$AssocID = $_GET['cid'];
if(strlen($_SESSION['wadmin'])==0)
  { 
    header('location:../index.php');
}
else {
  if(isset($_GET['data']) && $_GET['action']=='del')
    {
    $userid=$_GET['data'];
    $query=mysqli_query($con,"delete from l_associationmember where id='$userid'");
    $succes = "Successfuly Deleted!";
    header('location:L_viewAssociation.php');
    
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>የውሻ ክትባቱን የተሰጣቸው /ያገኙ መረጃ</title>

  <!-- stylesheet -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css">
  <link rel="stylesheet" href="../assets/plugins/tempusdominus-bootstrap-4/css/tempusdominus-bootstrap-4.min.css">
  <link rel="stylesheet" href="../assets/plugins/icheck-bootstrap/icheck-bootstrap.min.css">
  <link rel="stylesheet" href="../assets/plugins/jqvmap/jqvmap.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
  <link rel="stylesheet" href="../assets/plugins/overlayScrollbars/css/OverlayScrollbars.min.css">
  <link rel="stylesheet" href="../assets/plugins/daterangepicker/daterangepicker.css">
  <link rel="stylesheet" href="../assets/plugins/summernote/summernote-bs4.min.css">




  <link rel="stylesheet" href="../assets/plugins/daterangepicker/daterangepicker.css">
  <link rel="stylesheet" href="../assets/plugins/icheck-bootstrap/icheck-bootstrap.min.css">
  <link rel="stylesheet" href="../assets/plugins/tempusdominus-bootstrap-4/css/tempusdominus-bootstrap-4.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2/css/select2.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css">
  <link rel="stylesheet" href="../assets/plugins/bootstrap4-duallistbox/bootstrap-duallistbox.min.css">
  <link rel="stylesheet" href="../assets/plugins/bs-stepper/css/bs-stepper.min.css">
  <link rel="stylesheet" href="../assets/plugins/dropzone/min/dropzone.min.css">
  <link rel="stylesheet" href="../assets/dist/css/adminlte.min.css">

   <!-- DataTables -->
  <link rel="stylesheet" href="../assets/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css">
  <link rel="stylesheet" href="../assets/plugins/datatables-responsive/css/responsive.bootstrap4.min.css">
  <link rel="stylesheet" href="../assets/plugins/datatables-buttons/css/buttons.bootstrap4.min.css">
  <link rel="stylesheet" href="../assets/plugins/flag-icon-css/css/flag-icon.min.css">
  <style>
  tr:hover {background-image: linear-gradient(to right, pink, orange,gray);}
 </style>

</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">


  <!-- Navbar -->
  <?php include("includes/header.php")?>

  <!-- Sidebar -->
  <?php include("includes/sidebar.php")?>
  

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0">የውሻ ክትባቱን የተሰጣቸው /ያገኙ መረጃ</h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item active">Data</li>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        <div class="row">
      
        <div class="col-lg-12 col-12">
            <?php if($succes)
            {?>
              <div class="card card-success">
              <div class="card-header ">
                <h3 class="card-title">
            <b></b> <?php echo htmlentities($succes);?>
            </h3>
              </div>
            <?php } else { ?>
              <div class="card card-info">
              <div class="card-header " >
                <h3 class="card-title">
                <Strong> <th>የውሻ ክትባቱን የተሰጣቸው /ያገኙ መረጃ</th></Strong>
                </h3>
              </div>
              <?php }?>
         
              <!-- /.card-header -->
              <div class="card-body">
                <table id="example1" class="table table-bordered table-sm ">
                  <thead>
                  <tr>
                    <th>No</th>
                    <th>ስም ዝርዝር</th>
                    <th>ወረዳ</th>
                    <th>ብሎክ</th>
                    <th>ፆታ</th>
                    <th>ዕድሜ</th>
                    <th>ሰልክ ቁጥር</th>
                    <th>አደረጃጀት</th>
                    <th>የአባላት ብዘት</th>
                   
                    <th>ባለቤት ያላቸው ውሾች ብዛት</th>
                    <th>የክትባት ዓይነት</th>
                    <th>የጎዳና ላይ ውሾች ብዛት</th>
                    <th>የክትባት ዓይነት</th>
                  

                   
                    
                   
                  </tr>
                  </thead>
                  <tbody>
                  <?php
                     $st = mysqli_query($con,"SELECT * FROM users WHERE id='$uid'");
                     $ns=mysqli_fetch_array($st);
                     $woredas= $con->real_escape_string($ns['woreda_id']);
                     $wname=$con->real_escape_string($ns['woredaname']);

                    
                     
                     


                     $query=mysqli_query($con,"select * from L_dog_received_vaccine where woreda_id='$woredas'  order by id DESC");
                      $nm=0;
                      while($row=mysqli_fetch_array($query))
                      {
                      $nm=$nm+1 ;
                     
                    ?>   

                  <tr>
                  <td><?php echo htmlentities($nm);?></td>
                  <?php 
                    $farmers_id=$row['member_id'];
                    $status = $row['registered_status'];
                    $structure = $row['structure'];
                    
                    
                    if($structure=="በግል"){
                          $fullname1;
                          $gender1;
                          $worktype1;
                          $block;
                          $phone;
                          $subcity1;
                          $woreda1;
                        if ($status=="አርሶ አደር") {
                          $farmers = mysqli_query($con,"SELECT * FROM farmersdb WHERE reg_code_no = '$farmers_id'");
                          $w=mysqli_fetch_array($farmers);
                            $fullname1= $w['fullname'];
                            $gender1 = $w['gender'];
                            $worktype1= $w['work_type'];
                            $birthDate = $w['birth_date'];
                            $block = $w['c_seferi'];
                            $phone = $w['c_phone_no'];
                            $subcity1 = $w['subcity_id'];
                            $woreda1 = $w['woreda_id'];
                        }
                        elseif($status== "የአርሶ አደር ቤተሰብ") {
                          $farmers = mysqli_query($con,"SELECT * FROM farmerfamilydb WHERE reg_code_no = '$farmers_id'");
                          $w=mysqli_fetch_array($farmers);
                            $fullname1= $w['fullname'];
                            $gender1 = $w['gender'];
                            $worktype1= $w['work_type'];
                            $block = "--";
                            $birthDate = $w['birth_date'];
                            $phone = "--";
                            $subcity1 = $w['subcity_id'];
                            $woreda1 = $w['woreda_id'];
                        }
                        else{
                            $farmers = mysqli_query($con,"SELECT * FROM l_userinformation WHERE reg_code_no = '$farmers_id'");
                            $w=mysqli_fetch_array($farmers);
                            $fullname1= $w['fullname'];
                            $gender1 = $w['gender'];
                            $worktype1= $w['work_type'];
                            $block = $w['blocks'];
                            $birthDate = $w['birth_date'];
                            $phone = $w['phone'];
                            $subcity1 = $w['subcity_id'];
                            $woreda1 = $w['woreda_id'];
                        }

                        $wna = mysqli_query($con,"SELECT * FROM woreda WHERE id = '$woreda1'");
                        $s=mysqli_fetch_array($wna);
                        $woredaname= $s['woredaname'];
                        ?>

                        <td><?php echo htmlentities($fullname1);?></td>
                        <td><?php echo htmlentities($woredaname);?></td>
                        <td><?php echo htmlentities($block);?></td>
                        <td><?php echo htmlentities($gender1);?></td>
                        <td>
                        <?php
                          $years= (date('Y') - date('Y',strtotime($birthDate)));
                          echo htmlentities($years);
                        ?>
                      </td>
                        <td><?php echo htmlentities($phone);?></td>
                  <?php
                  }
                  // ==================
                  // == Institution ===
                  // ==================
                  
                  elseif ($structure=="በተቋም") {

                    $l_id=$row['member_id'];
                    $ass = mysqli_query($con,"SELECT * FROM l_institution WHERE code = '$l_id'");
                    $sw=mysqli_fetch_array($ass);
                    $fulln= $sw['institution_name'];
                    $gender1 = "--";
                    $worktype1= $sw['institution_type'];
                    $birthDate = "--";
                    $block = $sw['blocks'];
                    $phone = $sw['phones'];
                    $subcity1 = $sw['subcity_id'];
                    $woreda1 = $sw['woreda_id'];
                    $asid = $sw['id'];

                       $wna = mysqli_query($con,"SELECT * FROM woreda WHERE id = '$woreda1'");
                        $s=mysqli_fetch_array($wna);
                        $woredaname= $s['woredaname'];

                       
                    ?>
                        <td><?php echo htmlentities($fulln);?></td>
                        <td><?php echo htmlentities($woredaname);?></td>
                        <td><?php echo htmlentities($block);?></td>
                        <td><?php echo htmlentities($gender1);?></td>
                        <td><?php echo htmlentities($birthDate); ?></td>
                        <td><?php echo htmlentities($phone);?></td>
                        
                    <?php 

                    
                  }
                  else{
                   
                    $l_id=$row['member_id'];
                    $ass = mysqli_query($con,"SELECT * FROM l_association WHERE id = '$l_id'");
                    $sw=mysqli_fetch_array($ass);
                    $fulln= $sw['association_name'];
                    $gender1 = "--";
                    $worktype1= $sw['work_type'];
                    $birthDate = $sw['association_year'];
                    $block = $sw['work_zone'];
                    $phone = $sw['work_phone'];
                    $subcity1 = $sw['subcity_id'];
                    $woreda1 = $sw['woreda_id'];
                    $asid = $sw['id'];

                       $wna = mysqli_query($con,"SELECT * FROM woreda WHERE id = '$woreda1'");
                        $s=mysqli_fetch_array($wna);
                        $woredaname= $s['woredaname'];

                       
                    ?>
                        <td><?php echo htmlentities($fulln);?></td>
                        <td><?php echo htmlentities($woredaname);?></td>
                        <td><?php echo htmlentities($block);?></td>
                        <td><?php echo htmlentities($gender1);?></td>
                        <td><?php echo htmlentities($birthDate); ?></td>
                        <td><?php echo htmlentities($phone);?></td>
                        
                    <?php 
                     }
                    ?>
                  

                  <td><?php echo htmlentities($row['structure']);?></td>
                  <td> 
                  <?php
                  
                  if($structure!="በግል" && $structure!="በተቋም")
                   {
                        ?>
                       
                            <a href="L_viewSingleAssociationMember.php?cid=<?php echo htmlentities($asid);?>">
                            <button type="button" class="btn btn-success">
                            <?php
                          
                          $quss=mysqli_query($con,"select * from l_associationmember where assoc_id = '$asid'");
                            $nm=0;
                            while($ra=mysqli_fetch_array($quss))
                            {
                            $nm=$nm+1;
                            }
                            echo htmlentities($nm);
                          ?> 
                          </button></a> 
                        <?
                  }
                  else{
                    ?> 


                    <?php
                  } 
                 
                  
                  ?>
                  </td>
                  <td><?php echo htmlentities($row['owners_dg_quantity']);?></td>
                  <td><?php echo htmlentities($row['owners_vaccine_type']);?></td>
                  <td><?php echo htmlentities($row['street_dg_quantity']);?></td>
                  <td><?php echo htmlentities($row['street_vaccine_type']);?></td>
                 

                    
                  </tr>
                  <?php   }?>
                  </tbody>
                 
                </table>
              </div>
              <!-- /.card-body -->


              <div class="modal fade" id="modal-lg">
                  <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                      <div class="modal-header">
                        <h4 class="modal-title">Large Modal</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                          <span aria-hidden="true">&times;</span>
                        </button>
                      </div>
                      <div class="modal-body">
                        <p>One fine body&hellip;</p>
                      </div>
                      <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-primary">Save changes</button>
                      </div>
                    </div>
                    <!-- /.modal-content -->
                  </div>
                  <!-- /.modal-dialog -->
                </div>
            </div>
                </div>
              </div>
          </div>
        <!-- /.row (main row) -->
      </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->
  </div>
  <!-- /.content-wrapper -->
  <?php include("includes/footer.php");?>
  <!-- Control Sidebar -->
  <aside class="control-sidebar control-sidebar-dark">
    <!-- Control sidebar content goes here -->
  </aside>
  <!-- /.control-sidebar -->
</div>
<!-- ./wrapper -->
<script>
$(function () {
  $.validator.setDefaults({
    submitHandler: function () {
      alert( "Form successful submitted!" );
    }
  });
  $('#quickForm').validate({
    rules: {
      email: {
        required: true,
        email: true,
      },
      password: {
        required: true,
        minlength: 6
      },
      terms: {
        required: true
      },
    },
    messages: {
      email: {
        required: "Please enter a email address",
        email: "Please enter a valid email address"
      },
      password: {
        required: "Please provide a password",
        minlength: "Your password must be at least 5 characters long"
      },
      terms: "Please accept our terms"
    },
    errorElement: 'span',
    errorPlacement: function (error, element) {
      error.addClass('invalid-feedback');
      element.closest('.form-group').append(error);
    },
    highlight: function (element, errorClass, validClass) {
      $(element).addClass('is-invalid');
    },
    unhighlight: function (element, errorClass, validClass) {
      $(element).removeClass('is-invalid');
    }
  });
});
</script>
<script src="includes/js/control.js"></script>
<script src="../assets/plugins/jquery-validation/jquery.validate.min.js"></script>
<script src="../assets/plugins/jquery-validation/additional-methods.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/jquery-ui/jquery-ui.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/plugins/chart.js/Chart.min.js"></script>
<script src="../assets/plugins/sparklines/sparkline.js"></script>
<script src="../assets/plugins/jqvmap/jquery.vmap.min.js"></script>
<script src="../assets/plugins/jqvmap/maps/jquery.vmap.usa.js"></script>
<script src="../assets/plugins/jquery-knob/jquery.knob.min.js"></script>
<script src="../assets/plugins/moment/moment.min.js"></script>
<script src="../assets/plugins/daterangepicker/daterangepicker.js"></script>
<script src="../assets/plugins/tempusdominus-bootstrap-4/js/tempusdominus-bootstrap-4.min.js"></script>
<script src="../assets/plugins/summernote/summernote-bs4.min.js"></script>
<script src="../assets/plugins/overlayScrollbars/js/jquery.overlayScrollbars.min.js"></script>
<script src="../dist/js/adminlte.js"></script>
<script src="../dist/js/pages/dashboard.js"></script>
<script src="../assets/plugins/select2/js/select2.full.min.js"></script>
<script src="../assets/plugins/bootstrap4-duallistbox/jquery.bootstrap-duallistbox.min.js"></script>
<script src="../assets/plugins/moment/moment.min.js"></script>
<script src="../assets/plugins/inputmask/jquery.inputmask.min.js"></script>
<script src="../assets/plugins/daterangepicker/daterangepicker.js"></script>
<script src="../assets/plugins/tempusdominus-bootstrap-4/js/tempusdominus-bootstrap-4.min.js"></script>
<script src="../assets/plugins/bootstrap-switch/js/bootstrap-switch.min.js"></script>
<script src="../assets/plugins/bs-stepper/js/bs-stepper.min.js"></script>
<script src="../assets/plugins/dropzone/min/dropzone.min.js"></script>
<script src="../dist/js/demo.js"></script>

<!-- DataTables  & Plugins -->
<script src="../assets/plugins/datatables/jquery.dataTables.min.js"></script>
<script src="../assets/plugins/datatables-bs4/js/dataTables.bootstrap4.min.js"></script>
<script src="../assets/plugins/datatables-responsive/js/dataTables.responsive.min.js"></script>
<script src="../assets/plugins/datatables-responsive/js/responsive.bootstrap4.min.js"></script>
<script src="../assets/plugins/datatables-buttons/js/dataTables.buttons.min.js"></script>
<script src="../assets/plugins/datatables-buttons/js/buttons.bootstrap4.min.js"></script>
<script src="../assets/plugins/jszip/jszip.min.js"></script>
<script src="../assets/plugins/pdfmake/pdfmake.min.js"></script>
<script src="../assets/plugins/pdfmake/vfs_fonts.js"></script>
<script src="../assets/plugins/datatables-buttons/js/buttons.html5.min.js"></script>
<script src="../assets/plugins/datatables-buttons/js/buttons.print.min.js"></script>
<script src="../assets/plugins/datatables-buttons/js/buttons.colVis.min.js"></script>
<script>
  $(function () {
    $("#example1").DataTable({
      "responsive": true, "lengthChange": false, "autoWidth": false,
      "buttons": ["copy", "csv", "excel", "pdf", "print",]
    }).buttons().container().appendTo('#example1_wrapper .col-md-6:eq(0)');
    $('#example2').DataTable({
      "paging": true,
      "lengthChange": false,
      "searching": false,
      "ordering": true,
      "info": true,
      "autoWidth": false,
      "responsive": true,
    });
  });
</script>

<script>
  
  $(function () {
    //Initialize Select2 Elements
    $('.select2').select2()

    //Initialize Select2 Elements
    $('.select2bs4').select2({
      theme: 'bootstrap4'
    })

    //Datemask dd/mm/yyyy
    $('#datemask').inputmask('dd/mm/yyyy', { 'placeholder': 'dd/mm/yyyy' })
    //Datemask2 mm/dd/yyyy
    $('#datemask2').inputmask('mm/dd/yyyy', { 'placeholder': 'mm/dd/yyyy' })
    //Money Euro
    $('[data-mask]').inputmask()

    //Date picker
    $('#reservationdate').datetimepicker({
        format: 'L'
    });

    //Date and time picker
    $('#reservationdatetime').datetimepicker({ icons: { time: 'far fa-clock' } });

    //Date range picker
    $('#reservation').daterangepicker()
    //Date range picker with time picker
    $('#reservationtime').daterangepicker({
      timePicker: true,
      timePickerIncrement: 30,
      locale: {
        format: 'MM/DD/YYYY hh:mm A'
      }
    })
    //Date range as a button
    $('#daterange-btn').daterangepicker(
      {
        ranges   : {
          'Today'       : [moment(), moment()],
          'Yesterday'   : [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
          'Last 7 Days' : [moment().subtract(6, 'days'), moment()],
          'Last 30 Days': [moment().subtract(29, 'days'), moment()],
          'This Month'  : [moment().startOf('month'), moment().endOf('month')],
          'Last Month'  : [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')]
        },
        startDate: moment().subtract(29, 'days'),
        endDate  : moment()
      },
      function (start, end) {
        $('#reportrange span').html(start.format('MMMM D, YYYY') + ' - ' + end.format('MMMM D, YYYY'))
      }
    )

    //Timepicker
    $('#timepicker').datetimepicker({
      format: 'LT'
    })

    //Bootstrap Duallistbox
    $('.duallistbox').bootstrapDualListbox()

    //Colorpicker
    $('.my-colorpicker1').colorpicker()
    //color picker with addon
    $('.my-colorpicker2').colorpicker()

    $('.my-colorpicker2').on('colorpickerChange', function(event) {
      $('.my-colorpicker2 .fa-square').css('color', event.color.toString());
    })

    $("input[data-bootstrap-switch]").each(function(){
      $(this).bootstrapSwitch('state', $(this).prop('checked'));
    })

  })
  // BS-Stepper Init
  document.addEventListener('DOMContentLoaded', function () {
    window.stepper = new Stepper(document.querySelector('.bs-stepper'))
  })

  // DropzoneJS Demo Code Start
  Dropzone.autoDiscover = false

  // Get the template HTML and remove it from the doumenthe template HTML and remove it from the doument
  var previewNode = document.querySelector("#template")
  previewNode.id = ""
  var previewTemplate = previewNode.parentNode.innerHTML
  previewNode.parentNode.removeChild(previewNode)

  var myDropzone = new Dropzone(document.body, { // Make the whole body a dropzone
    url: "/target-url", // Set the url
    thumbnailWidth: 80,
    thumbnailHeight: 80,
    parallelUploads: 20,
    previewTemplate: previewTemplate,
    autoQueue: false, // Make sure the files aren't queued until manually added
    previewsContainer: "#previews", // Define the container to display the previews
    clickable: ".fileinput-button" // Define the element that should be used as click trigger to select files.
  })

  myDropzone.on("addedfile", function(file) {
    // Hookup the start button
    file.previewElement.querySelector(".start").onclick = function() { myDropzone.enqueueFile(file) }
  })

  // Update the total progress bar
  myDropzone.on("totaluploadprogress", function(progress) {
    document.querySelector("#total-progress .progress-bar").style.width = progress + "%"
  })

  myDropzone.on("sending", function(file) {
    // Show the total progress bar when upload starts
    document.querySelector("#total-progress").style.opacity = "1"
    // And disable the start button
    file.previewElement.querySelector(".start").setAttribute("disabled", "disabled")
  })

  // Hide the total progress bar when nothing's uploading anymore
  myDropzone.on("queuecomplete", function(progress) {
    document.querySelector("#total-progress").style.opacity = "0"
  })

  // Setup the buttons for all transfers
  // The "add files" button doesn't need to be setup because the config
  // `clickable` has already been specified.
  document.querySelector("#actions .start").onclick = function() {
    myDropzone.enqueueFiles(myDropzone.getFilesWithStatus(Dropzone.ADDED))
  }
  document.querySelector("#actions .cancel").onclick = function() {
    myDropzone.removeAllFiles(true)
  }
  // DropzoneJS Demo Code End

</script>
</body>
</html>
<?php }?>