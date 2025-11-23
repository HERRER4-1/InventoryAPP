<body class="<?php echo THEME ?> sidebar-collapse sidebar-open">
    <div class="wrapper">
        <?php
        if (!isset($_SESSION)) exit("<script>window.location.href = '../';</script>");
        ?>

        <!-- Right side column. Contains the navbar and content of the page -->
        <div class="content-wrapper" style="margin: 0;">
            <!-- Main content -->
            <section class="content">
                <div class="row">
                    <div class="col-sm-2"></div>
                    <div class="col-sm-8">
                        <div class="box box-primary" style="border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); border: 1px solid #e3e6f0;">
                            <div class="box-header with-border" style="background: linear-gradient(135deg, #119f1fd5 0%, #0bc145d8 100%); border-radius: 12px 12px 0 0; padding: 20px;">
                                <h4 class="text-center" style="color: white; margin: 0; font-weight: 600;">
                                    <i class="fa fa-plus-circle" style="margin-right: 8px;"></i>Registrar Nuevo Gasto
                                </h4>
                            </div><!-- /.box-header -->
                            <div class="box-body" style="padding: 25px;">
                                <div id="contenedor_form">
                                    <div class="form-group">
                                        <label for="importe" style="font-weight: 600; color: #495057; margin-bottom: 8px;">
                                            <i class="fa fa-dollar-sign" style="margin-right: 6px; color: #4e73df;"></i>Importe
                                        </label>
                                        <input data-requerido="true" type="number" id="importe" class="form-control" 
                                               placeholder="Ej: 150.00" 
                                               style="border-radius: 8px; border: 1.5px solid #e3e6f0; padding: 10px 15px; transition: all 0.3s;">
                                    </div>
                                    <div class="form-group">
                                        <label for="concepto" style="font-weight: 600; color: #495057; margin-bottom: 8px;">
                                            <i class="fa fa-tag" style="margin-right: 6px; color: #4e73df;"></i>Concepto
                                        </label>
                                        <input data-requerido="true" type="text" id="concepto" class="form-control" 
                                               placeholder="¿En qué se gastó? Ej: Material de oficina" 
                                               style="border-radius: 8px; border: 1.5px solid #e3e6f0; padding: 10px 15px; transition: all 0.3s;">
                                    </div>
                                    <div class="form-group">
                                        <label for="descripcion" style="font-weight: 600; color: #495057; margin-bottom: 8px;">
                                            <i class="fa fa-align-left" style="margin-right: 6px; color: #4e73df;"></i>Descripción
                                        </label>
                                        <input data-requerido="true" type="text" id="descripcion" class="form-control"
                                               placeholder="Detalles adicionales del gasto realizado" 
                                               style="border-radius: 8px; border: 1.5px solid #e3e6f0; padding: 10px 15px; transition: all 0.3s;">
                                    </div>
                                </div>
                                <button id="guardar_gasto" class="btn btn-success form-control" 
                                        style="border-radius: 8px; font-weight: 600; margin-top: 15px; btn-success border: none; transition: all 0.3s;">
                                    <i class="fa fa-save" style="margin-right: 8px;"></i>Guardar Gasto
                                </button>     
                            </div><!-- /.box-body -->
                        </div><!-- /.box -->
                    </div>
                    <div class="col-sm-2"></div>
                </div><!-- /.row -->
            </section><!-- /.content -->
        </div>
    </div>

    <!-- SCRIPTS -->
    <!-- jQuery 2.1.3 -->
    <script src="./public/plugins/jQuery/jQuery-2.1.3.min.js"></script>
    <!-- Bootstrap 3.3.2 JS -->
    <script src="./public/bootstrap/js/bootstrap.min.js" type="text/javascript"></script>
    <!-- SlimScroll -->
    <script src="./public/plugins/slimScroll/jquery.slimscroll.min.js" type="text/javascript"></script>
    <!-- FastClick -->
    <script src='./public/plugins/fastclick/fastclick.min.js'></script>
    <!-- AdminLTE App -->
    <script src="./public/dist/js/app.min.js" type="text/javascript"></script>

    <style>
        .form-control:focus {
            border-color: #4e73df !important;
            box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.15) !important;
        }
        
        .btn-success:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(28, 200, 138, 0.3);
        }
        
        .box-primary {
            transition: transform 0.2s ease;
        }
        
        .box-primary:hover {
            transform: translateY(-2px);
        }
    </style>

    <script src="./js/gastos.js"></script>
</body>