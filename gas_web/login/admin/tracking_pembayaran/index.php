<!DOCTYPE html>
<html lang="en" data-bs-theme="auto">

  <?php include "../dashboard/head.php"; ?>

  <body>
    
    <?php include "../dashboard/icon.php"; ?>
    
    <?php include "../dashboard/header.php"; ?>

    <?php       
    // Koneksi sudah ada dari head.php
    //fungsi tanggal
    include "../../koneksi/fungsi_indotgl.php";
    //fungsi tanggal
    include "../../koneksi/fungsi_waktu.php";

    //hari ini
    $hariini = date('Y-m-d');

    ?>


    <div class="container-fluid">
      <div class="row">

      <?php include "../dashboard/menu.php"; ?>


        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
          <div
            class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom"
          >
            <div class="btn-toolbar mb-2 mb-md-0">
              <!-- top heading removed as requested -->
            </div>
          </div>

          <!-- ISI HALAMAN -->
          
            <!-- Row -->
            <div class="row row-sm">
                <div class="col-lg-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Tracking Pembayaran Pinjaman</h5>
                        </div> 
                        <div class="card-body">
                            <style>
                              /* Adopted from Pencairan Tabungan styles to match visuals */
                              #user_data { font-size: 0.88rem; table-layout: auto; width: 100%; }
                              #user_data th {
                                padding: 10px 8px; white-space: nowrap; font-weight: 700; background-color: #f6f7fb; border: 1px solid #e8e9ed; color: #344054; font-size: 0.9rem; text-align: center !important;
                              }
                              /* Remove DataTables sorting arrows/icons for cleaner header */
                              #user_data thead th.sorting:after,
                              #user_data thead th.sorting_asc:after,
                              #user_data thead th.sorting_desc:after,
                              #user_data thead th.sorting:before,
                              #user_data thead th.sorting_asc:before,
                              #user_data thead th.sorting_desc:before,
                              #user_data thead th:after,
                              #user_data thead th:before { display: none !important; content: none !important; background-image: none !important; }

                              #user_data td { padding: 10px 8px; vertical-align: middle; overflow: hidden; border: 1px solid #eef0f4; color: #222; white-space: nowrap; text-overflow: ellipsis; }

                              .table-responsive { overflow-x: auto; max-width: 100%; }
                              .btn-sm { padding: 0.35rem 0.5rem; font-size: 0.78rem; margin: 2px; }
                              .cell-ellipsis { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 220px; }
                              .cell-wrap { display: block; white-space: normal; word-wrap: break-word; overflow-wrap: anywhere; max-width: 320px; }

                              /* Column sizing: adjust for 8 columns with fixed layout */
                              #user_data { table-layout: fixed; }
                              
                              #user_data th:nth-child(1),
                              #user_data td:nth-child(1) { width: 4%; min-width: 35px; white-space: nowrap; text-align: center; }  /* No */
                              
                              #user_data th:nth-child(2),
                              #user_data td:nth-child(2) { width: 10%; min-width: 90px; white-space: nowrap; text-align: center; }  /* ID Akun */
                              
                              #user_data th:nth-child(3),
                              #user_data td:nth-child(3) { width: 12%; min-width: 100px; text-align: left; }  /* Jenis Pinjaman */
                              
                              #user_data th:nth-child(4),
                              #user_data td:nth-child(4) { width: 12%; min-width: 100px; white-space: nowrap; text-align: center; }  /* Jatuh Tempo */
                              
                              #user_data th:nth-child(5),
                              #user_data td:nth-child(5) { width: 10%; min-width: 80px; white-space: nowrap; text-align: center; }  /* Cicilan Ke */
                              
                              #user_data th:nth-child(6),
                              #user_data td:nth-child(6) { width: 12%; min-width: 100px; white-space: nowrap; text-align: right; padding-right: 12px; }  /* Jumlah */
                              
                              #user_data th:nth-child(7),
                              #user_data td:nth-child(7) { width: 12%; min-width: 90px; white-space: nowrap; text-align: center; }  /* Status */
                              
                              #user_data th:nth-child(8),
                              #user_data td:nth-child(8) { width: 16%; min-width: 120px; text-align: left; }  /* Keterangan */

                              .table { margin-bottom: 0; border-radius: 8px; }
                              #user_data tbody tr:hover { background: #fbfcff; }

                              /* status badges within the table cells */
                              #user_data .badge {
                                font-size: 0.85rem;
                                padding: 0.35em 0.65em;
                                border-radius: 0.375rem;
                              }
                            </style>

                            <!-- Filter controls: user search, jenis pinjaman, status -->
                            <div class="row g-2 mb-3">
                              <div class="col-auto">
                                <input type="text" id="search_user" class="form-control form-control-sm" placeholder="Cari ID Akun">
                              </div>
                              <div class="col-auto">
                                <select id="filter_type" class="form-select form-select-sm" style="min-width: 160px;">
                                  <option value="">Semua Jenis</option>
                                  <option value="biasa">Pinjaman Biasa</option>
                                  <option value="kredit">Pinjaman Kredit</option>
                                </select>
                              </div>
                              <div class="col-auto">
                                <select id="filter_status" class="form-select form-select-sm" style="min-width: 160px;">
                                  <option value="">Semua Status</option>
                                  <option value="paid">Lunas</option>
                                  <option value="pending">Menunggu</option>
                                  <option value="overdue">Tunggakan</option>
                                </select>
                              </div>
                              <div class="col-auto">
                                <button id="btn_apply_filters" class="btn btn-sm btn-primary">Terapkan</button>
                              </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-bordered  table-hover mb-0 text-nowrap border-bottom w-100" id="user_data" border="1">
                                    <thead>
                                        <tr>
                                            <th class="text-center">No</th>
                                            <th class="text-center">ID Akun</th>
                                            <th class="text-center">Jenis Pinjaman</th>
                                            <th class="text-center">Jatuh Tempo</th>
                                            <th class="text-center">Cicilan Ke</th>
                                            <th class="text-center">Jumlah</th>
                                            <th class="text-center">Status</th>
                                            <th class="text-center">Keterangan</th>
                                        </tr>
                                    </thead>
                                        <?php
                                        // removed export / print controls per design: buttons and modals were deleted
                                        ?>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- End Row -->


        </main>
      </div>
    </div>

    <?php include "../dashboard/js.php"; ?>

    <!-- DATA TABLE JS-->
    <script src="../../../assets/plugins/datatable/js/jquery.dataTables.min.js"></script>
    <script src="../../../assets/plugins/datatable/js/dataTables.bootstrap5.js"></script>
    <script src="../../../assets/plugins/datatable/js/dataTables.buttons.min.js"></script>
    <script src="../../../assets/plugins/datatable/js/buttons.bootstrap5.min.js"></script>
    <script src="../../../assets/plugins/datatable/js/jszip.min.js"></script>
    <script src="../../../assets/plugins/datatable/pdfmake/pdfmake.min.js"></script>
    <script src="../../../assets/plugins/datatable/pdfmake/vfs_fonts.js"></script>
    <script src="../../../assets/plugins/datatable/js/buttons.html5.min.js"></script>
    <script src="../../../assets/plugins/datatable/js/buttons.print.min.js"></script>
    <script src="../../../assets/plugins/datatable/js/buttons.colVis.min.js"></script>
    <script src="../../../assets/plugins/datatable/dataTables.responsive.min.js"></script>
    <script src="../../../assets/plugins/datatable/responsive.bootstrap5.min.js"></script>
    <script src="../../../assets/js/table-data.js"></script>
    
        
    <!-- INTERNAL Notifications js -->
    <script src="../../../assets/plugins/notify/js/rainbow.js"></script>
    <!--script src="public/assets/plugins/notify/js/sample.js"></script-->
    <script src="../../../assets/plugins/notify/js/jquery.growl.js"></script>
    <script src="../../../assets/plugins/notify/js/notifIt.js"></script>

        <!-- Server Side -->
        <script type="text/javascript" language="javascript" >        
            var dataTable = $('#user_data').DataTable({
                "processing":true,
                "serverSide":true,
              "order":[[3, 'asc']], // backend enforces grouping per transaksi pinjaman, then cicilan
                "dom": 'rtip', // hide length (l) and filter (f) controls
                "searching": false,
                "lengthChange": false,
                "ajax":{
                    url:"../../function/fetch_pembayaran_pinjam.php",
                    type:"POST",
                    data: function(d){
                        d.filter_user = $('#search_user').val().trim();
                        d.filter_type = $('#filter_type').val();
                        d.filter_status = $('#filter_status').val();
                    }
                },
                "columnDefs":[
                    {
                        "targets":[0],
                        "orderable":false,
                    },
                ],

            });

            // apply filters
            $('#btn_apply_filters').on('click', function(){
                dataTable.ajax.reload();
            });

            // No status-pill buttons on this page; filters use dropdown + Terapkan button

        </script>
        <!-- END Server Side --> 

      <!-- modal detail -->
      <div id="myModal" class="modal fade" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
          <div class="modal-content">
            <!--Modal header-->
            <div class="modal-header">
              <h5 class="modal-title">Detail Pembayaran Pinjaman</h5>
            </div>
            <!--Modal body-->
            <div class="modal-body">
              <div class="fetched-data"></div>
            </div>
            <!--Modal footer-->
          <div class="modal-footer">
              <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Tutup</button>
          </div>
          </div>
        </div>
      </div>
      <!-- END modal detail -->

      <!-- Data Modal-->
      <script type="text/javascript">
        $(document).ready(function(){
            $('#myModal').on('show.bs.modal', function (e) {
                var rowid = $(e.relatedTarget).data('id');
                $.ajax({
                    type : 'post',
                    url : 'detail_pembayaran.php',
                    data :  'id=' + encodeURIComponent(rowid),
                    success : function(data){
                        $('.fetched-data').html(data);
                    }
                });
            });
        });
      </script>
      <!-- END Data Modal-->

      <!-- modal detail -->
      <div id="mdDelete" class="modal fade" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
          <div class="modal-content">
            <!--Modal header-->
            <div class="modal-header">
              <h5 class="modal-title">Hapus Transaksi</h5>
            </div>
            <!--Modal body-->
            <div class="modal-body">
              <div class="fetched-data"></div>
            </div>
          </div>
        </div>
      </div>
      <!-- END modal detail -->

      <!-- Data Modal-->
      <script type="text/javascript">
        $(document).ready(function(){
            $('#mdDelete').on('show.bs.modal', function (e) {
                var rowid = $(e.relatedTarget).data('id');
                //menggunakan fungsi ajax untuk pengambilan data
                $.ajax({
                    type : 'post',
                    url : 'hapus_transaksi.php',
                    data :  'no_transfer='+ rowid,
                    success : function(data){
                    $('.fetched-data').html(data);//menampilkan data ke dalam modal
                    }
                });
            });
        });
      </script>
      <!-- END Data Modal-->

  </body>
</html>
