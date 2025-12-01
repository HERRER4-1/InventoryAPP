<body class="<?php echo THEME ?> sidebar-collapse sidebar-open">
    <div class="wrapper" style="background-color: #ecf0f5;">

        <?php
        if (!isset($_SESSION))
            exit("<script>window.location.href = '../';</script>");

        // Obtener moneda local actual
        require_once 'modulos/db.php';
        function obtenerMonedaLocal()
        {
            global $base_de_datos;
            $query = "SELECT moneda FROM tasas_cambio WHERE es_local = 1 LIMIT 1";
            $stmt = $base_de_datos->query($query);

            if ($stmt && $stmt->rowCount() > 0) {
                $data = $stmt->fetch();
                return $data['moneda'];
            }
            return 'USD';
        }

        $moneda_local = obtenerMonedaLocal();
        $simbolos_moneda = [
            'USD' => '$',
            'VES' => 'Bs.',
            'PEN' => 'S/',
            'COP' => '$',
            'MXN' => '$',
            'ARS' => '$',
            'BRL' => 'R$',
            'CLP' => '$',
            'GTQ' => 'Q',
            'EUR' => '€'
        ];
        $simbolo_actual = $simbolos_moneda[$moneda_local] ?? '$';
        ?>

        <div class="row visible-print-block">
            <h1 class="text-center">Reporte de Créditos</h1><br>
            <h4 class="text-center">Moneda Local: <?php echo $moneda_local . ' (' . $simbolo_actual . ')'; ?></h4>
        </div>

        <div class="content-wrapper" style="margin: 0;" id="quitar">
            <!-- Main content -->
            <section class="content">
                <div class="row">
                    <div class="col-md-10 col-md-offset-1">
                        <div class="box box-primary"
                            style="border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); border: 1px solid #e3e6f0;">
                            <div class="box-header with-border"
                                style="background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); border-radius: 8px 8px 0 0; padding: 20px; border-bottom: none;">
                                <h3 class="text-center" style="color: white; margin: 0; font-weight: 600;">
                                    <i class="fa fa-credit-card" style="margin-right: 10px;"></i>Gestión de Créditos
                                </h3>
                            </div>
                            <div class="box-body" style="padding: 25px;">
                                <div class="table-responsive">
                                    <div id="contenedor_tabla"></div>
                                </div>
                            </div><!-- /.box-body -->
                            <div class="box-footer"
                                style="background: #f8f9fa; border-radius: 0 0 8px 8px; border-top: 1px solid #e3e6f0;">
                                <div class="row">
                                    <div class="col-md-6">
                                        <small class="text-muted">
                                            <i class="fa fa-info-circle"></i> Gestiona los créditos pendientes de tus
                                            clientes
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div><!-- /.box -->
                    </div><!-- /.col -->
                </div><!-- /.row -->
            </section><!-- /.content -->
        </div>
    </div>

    <!-- Modales -->
    <div id="modal_confirmar" class="modal fade" role="dialog">
        <div class="modal-dialog modal-sm">
            <div class="modal-content" style="border-radius: 8px;">
                <div class="modal-header" style="background: #e74c3c; color: white; border-radius: 8px 8px 0 0;">
                    <button type="button" class="close" data-dismiss="modal"
                        style="color: white; opacity: 0.8;">&times;</button>
                    <h4 class="modal-title"><i class="fa fa-exclamation-triangle"></i> Confirmar Eliminación</h4>
                </div>
                <div class="modal-body" style="padding: 25px;">
                    <div class="text-center">
                        <i class="fa fa-trash-o fa-3x text-danger" style="margin-bottom: 15px;"></i>
                        <p class="h5" style="line-height: 1.5;">
                            ¿Realmente deseas eliminar este crédito?<br>
                            <small class="text-muted">Esta acción no se puede deshacer.</small>
                        </p>
                    </div>
                </div>
                <div class="modal-footer" style="border-top: 1px solid #e3e6f0; padding: 20px;">
                    <div class="row">
                        <div class="col-xs-12">
                            <div hidden="hidden" class="alert text-center" style="margin-bottom: 15px;">
                                <span id="mostrar_resultados_eliminar"></span>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-xs-6">
                            <button id="cancelar_confirmacion_eliminar" data-dismiss="modal"
                                class="btn btn-default btn-block" style="border-radius: 6px;">
                                <i class="fa fa-times"></i> Cancelar
                            </button>
                        </div>
                        <div class="col-xs-6">
                            <button id="eliminar_producto" class="btn btn-danger btn-block" style="border-radius: 6px;">
                                <i class="fa fa-trash"></i> Eliminar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="modal_abonar" class="modal fade" role="dialog">
        <div class="modal-dialog">
            <div class="modal-content" style="border-radius: 8px;">
                <div class="modal-header" style="background: #27ae60; color: white; border-radius: 8px 8px 0 0;">
                    <button type="button" class="close" data-dismiss="modal"
                        style="color: white; opacity: 0.8;">&times;</button>
                    <h4 class="modal-title"><i class="fa fa-money"></i> Registrar Abono</h4>
                </div>
                <div class="modal-body" style="padding: 25px;">
                    <!-- Información del crédito -->
                    <div class="row" style="margin-bottom: 20px;">
                        <div class="col-md-6">
                            <div class="info-box bg-light-blue"
                                style="background: #e8f4fd !important; border: 1px solid #b3d9ff; border-radius: 6px;">
                                <div class="info-box-content" style="padding: 15px;">
                                    <span class="info-box-text" style="font-size: 12px; color: #666;">Cliente</span>
                                    <span class="info-box-number" style="font-size: 16px; font-weight: 600; color: #666;"
                                        id="modal_nombre_cliente">-</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-box bg-light-blue"
                                style="background: #e8f4fd !important; border: 1px solid #b3d9ff; border-radius: 6px;">
                                <div class="info-box-content" style="padding: 15px;">
                                    <span class="info-box-text" style="font-size: 12px; color: #666;">Saldo
                                        Pendiente</span>
                                    <span class="info-box-number"
                                        style="font-size: 16px; font-weight: 600; color: #e74c3c;"
                                        id="modal_saldo_pendiente">-</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-xs-12">
                            <h5 style="color: #495057; margin-bottom: 20px; text-align: center;">
                                <i class="fa fa-arrow-down"></i> Ingrese el monto del abono
                            </h5>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-8 col-md-offset-2">
                            <div class="form-group">
                                <label for="abono_monto" style="font-weight: 600; color: #495057;">
                                    <i class="fa fa-money"></i> Monto del Abono (<?php echo $simbolo_actual; ?>)
                                </label>
                                <div class="input-group">
                                    <span class="input-group-addon"
                                        style="background: #f8f9fa; border: 1px solid #e3e6f0;">
                                        <?php echo $simbolo_actual; ?>
                                    </span>
                                    <input class="form-control" placeholder="0.00" type="number" step="0.01"
                                        id="abono_monto" style="border: 1px solid #e3e6f0; border-radius: 0 4px 4px 0;">
                                </div>
                                <small class="text-muted">Ingrese el monto que desea abonar al crédito</small>
                            </div>
                        </div>
                    </div>

                    <!-- Información de cambio (si aplica) -->
                    <div class="row" style="margin-top: 15px; display: none;" id="contenedor_info_cambio">
                        <div class="col-xs-12">
                            <div class="alert alert-info" style="border-radius: 6px; margin-bottom: 0;">
                                <i class="fa fa-info-circle"></i>
                                <strong>Información:</strong>
                                El abono se registrará en <?php echo $moneda_local; ?>.
                                <span id="info_cambio"></span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="border-top: 1px solid #e3e6f0; padding: 20px;">
                    <div class="row">
                        <div class="col-xs-12">
                            <div hidden="hidden" class="alert text-center"
                                style="margin-bottom: 15px; border-radius: 6px;">
                                <span id="mostrar_resultados_abonar"></span>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-xs-6">
                            <button data-dismiss="modal" class="btn btn-block btn-danger" style="border-radius: 6px;">
                                <i class="fa fa-times"></i> Cancelar
                            </button>
                        </div>
                        <div class="col-xs-6">
                            <button id="abonar" class="btn btn-success btn-block" style="border-radius: 6px;">
                                <i class="fa fa-check"></i> Registrar Abono
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- SCRIPTS -->
    <script src="./public/plugins/jQuery/jQuery-2.1.3.min.js"></script>
    <script src="./public/bootstrap/js/bootstrap.min.js" type="text/javascript"></script>
    <script src="./public/plugins/slimScroll/jquery.slimscroll.min.js" type="text/javascript"></script>
    <script src='./public/plugins/fastclick/fastclick.min.js'></script>
    <script src="./public/dist/js/app.min.js" type="text/javascript"></script>

    <style>
        .table>thead>tr>th {
            background-color: #f8f9fa;
            border-bottom: 2px solid #e3e6f0;
            font-weight: 600;
            color: #495057;
        }

        .table>tbody>tr:hover {
            background-color: #f8f9fa;
        }

        .btn {
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .modal-content {
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            border: none;
        }

        .form-control {
            border-radius: 6px;
            border: 1px solid #e3e6f0;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: #3498db;
            box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, 0.15);
        }

        .info-box {
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
            border-radius: 6px;
        }

        .badge {
            border-radius: 10px;
            font-weight: 500;
        }
    </style>

    <script>
        // Pasar la moneda local a JavaScript
        var monedaLocal = '<?php echo $moneda_local; ?>';
        var simboloMoneda = '<?php echo $simbolo_actual; ?>';

        $(document).ready(function () {
            // Efectos visuales suaves
            $('.btn').hover(
                function () { $(this).css('transform', 'translateY(-1px)'); },
                function () { $(this).css('transform', 'translateY(0)'); }
            );
        });
    </script>

    <script src="./js/creditos.js"></script>