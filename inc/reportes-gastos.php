<body class="<?php echo THEME ?> sidebar-collapse sidebar-open">
    <div class="wrapper" style="background-color: #ecf0f5;">

        <?php
        if (!isset($_SESSION))
            exit("<script>window.location.href = '../';</script>");
        if ($_SESSION["administrador"] !== 1)
            exit('<div class="content-wrapper text-center" style="margin: 0; padding: 50px;">
                <h3>Acceso Restringido</h3>
                <p>Solamente el administrador puede ver esta sección</p>
                <i class="fa fa-lock fa-3x text-muted"></i>
            </div>');

        // Obtener moneda local del sistema
        require_once 'modulos/db.php';
        require_once 'modulos/ventas/ventas.php';
        $moneda_local = obtenerMonedaLocal();
        $simbolo_local = obtenerSimboloMoneda($moneda_local);
        ?>

        <div class="row visible-print-block">
            <h1 class="text-center">Reporte de Gastos</h1>
        </div>

        <div class="content-wrapper" style="margin: 0;" id="quitar">
            <!-- Main content -->
            <section class="content">
                <div class="row">
                    <!-- Panel de Filtros -->
                    <div class="col-md-12">
                        <div class="box box-solid box-primary">
                            <div class="box-header">
                                <h3 class="box-title">
                                    <i class="fa fa-calendar"></i> Configurar Reporte de Gastos
                                </h3>
                            </div>
                            <div class="box-body">
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>Fecha Inicial</label>
                                            <input id="fecha_inicio" type="datetime-local" class="form-control">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>Fecha Final</label>
                                            <input id="fecha_fin" type="datetime-local" class="form-control">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Totales -->
                    <div class="col-md-12">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="info-box bg-red">
                                    <span class="info-box-icon"><i class="fa fa-minus-circle"></i></span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Total en Gastos</span>
                                        <div class="progress">
                                            <div class="progress-bar" style="width: 100%"></div>
                                        </div>
                                        <span class="info-box-number"><?php echo $simbolo_local; ?> <span
                                        id="total_gastos">0.00</span></span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-box bg-green">
                                    <span class="info-box-icon"><i class="fa fa-money"></i></span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Moneda Local</span>
                                        <div class="progress">
                                            <div class="progress-bar" style="width: 100%"></div>
                                        </div>
                                        <span class="info-box-number"><?php echo $moneda_local; ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Resumen de Gastos -->
                    <div class="col-md-12">
                        <div class="box box-default">
                            <div class="box-header">
                                <h3 class="box-title">
                                    <i class="fa fa-list-alt"></i> Detalle de Gastos
                                </h3>
                                <div class="box-tools pull-right">
                                    <button type="button" class="btn btn-box-tool" data-widget="collapse">
                                        <i class="fa fa-minus"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="box-body">
                                <div id="contenedor_tabla" class="table-responsive">
                                    <table class="table table-striped table-hover">
                                        <thead>
                                            <tr class="bg-gray">
                                                <th class="text-center" width="15%">Importe</th>
                                                <th width="30%">Concepto</th>
                                                <th width="35%">Descripción</th>
                                                <th class="text-center" width="10%">Fecha</th>
                                                <th class="text-center" width="10%">Usuario</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td colspan="5" class="text-center text-muted">
                                                    <i class="fa fa-search"></i> Seleccione un rango de fechas para
                                                    generar el reporte
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Botón de Impresión -->
                    <div class="col-md-12 hidden-print">
                        <div class="text-center" style="margin: 20px 0;">
                            <button class="btn btn-lg btn-danger" onclick="window.print()">
                                <i class="fa fa-print"></i> Imprimir Reporte
                            </button>
                        </div>
                    </div>
                </div><!-- /.row -->
            </section><!-- /.content -->
        </div>
    </div>

    <!-- SCRIPTS -->
    <script src="./public/plugins/jQuery/jQuery-2.1.3.min.js"></script>
    <script src="./public/bootstrap/js/bootstrap.min.js" type="text/javascript"></script>
    <script src="./public/plugins/slimScroll/jquery.slimscroll.min.js" type="text/javascript"></script>
    <script src='./public/plugins/fastclick/fastclick.min.js'></script>
    <script src="./public/dist/js/app.min.js" type="text/javascript"></script>

    <script src="./js/reporte-gastos.js"></script>

    <script>
        // Pasar información de moneda a JavaScript
        var simboloMoneda = '<?php echo $simbolo_local; ?>';
    </script>
</body>