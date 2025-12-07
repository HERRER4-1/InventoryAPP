<body class="<?php echo THEME ?> sidebar-collapse sidebar-open">
    <div class="wrapper" style="background-color: #ecf0f5;">

        <?php
        if (!isset($_SESSION))
            exit("<script>window.location.href = '../';</script>");
        ?>

        <div class="row visible-print-block">
            <h1 class="text-center">Reporte de Ventas</h1>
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
                                    <i class="fa fa-calendar"></i> Configurar Reporte
                                </h3>
                            </div>
                            <div class="box-body">
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>Fecha Inicial</label>
                                            <input id="fecha_inicio" type="datetime-local" class="form-control">
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>Fecha Final</label>
                                            <input id="fecha_fin" type="datetime-local" class="form-control">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>Filtrar por Familia</label>
                                            <select class="form-control" name="familia" id="familia">
                                                <option value="*">Todas las familias</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Totales -->
                    <div class="col-md-12">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="small-box bg-green">
                                    <div class="inner">
                                        <h3>$ <span id="mostrar_total">0.00</span></h3>
                                        <p>Total en Ventas</p>
                                    </div>
                                    <div class="icon">
                                        <i class="fa fa-shopping-cart"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="small-box bg-blue">
                                    <div class="inner">
                                        <h3>$ <span id="mostrar_utilidad">0.00</span></h3>
                                        <p>Utilidad Generada</p>
                                    </div>
                                    <div class="icon">
                                        <i class="fa fa-line-chart"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="small-box bg-purple">
                                    <div class="inner">
                                        <h3> <span id="mostrar_productos">0</span></h3>
                                        <p>Total Productos Vendidos</p>
                                    </div>
                                    <div class="icon">
                                        <i class="fa fa-cubes"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Resumen por Familia -->
                    <div class="col-md-6">
                        <div class="box box-default">
                            <div class="box-header">
                                <h3 class="box-title">
                                    <i class="fa fa-tags"></i> Distribución por Familia
                                </h3>
                                <div class="box-tools pull-right">
                                    <button type="button" class="btn btn-box-tool" data-widget="collapse">
                                        <i class="fa fa-minus"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="box-body">
                                <div class="table-responsive">
                                    <table class="table table-bordered table-hover table-sm">
                                        <thead>
                                            <tr class="bg-gray">
                                                <th width="50%">Familia</th>
                                                <th width="25%" class="text-center">Total</th>
                                                <th width="25%" class="text-center">Utilidad</th>
                                            </tr>
                                        </thead>
                                        <tbody id="contenedor_tabla_por_familia">
                                            <tr>
                                                <td colspan="3" class="text-center text-muted">
                                                    <i class="fa fa-clock-o"></i> Esperando datos...
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Detalle Completo -->
                    <div class="col-md-6">
                        <div class="box box-default">
                            <div class="box-header">
                                <h3 class="box-title">
                                    <i class="fa fa-list-alt"></i> Detalle de Ventas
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
                                                <th>Venta</th>
                                                <th class="text-center">Productos</th>
                                                <th class="text-center">Total</th>
                                                <th class="text-center">Fecha</th>
                                                <th class="text-center">Usuario</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td colspan="5" class="text-center text-muted">
                                                    <i class="fa fa-search"></i> Use los filtros para generar el reporte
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

    <script src="./js/reporte-ventas.js"></script>