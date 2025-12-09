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
<body class="<?php echo THEME ?> sidebar-collapse sidebar-open">
    <div class="wrapper" style="background-color: #f8f9fa;">
        <div class="content-wrapper" style="margin: 0;" id="quitar">
            <!-- Main content -->
            <section class="content">
                <div class="row">
                    <div class="col-sm-10 col-sm-offset-1">
                        <div class="box box-default" style="border: 1px solid #dee2e6; background: white;">
                            <!-- Header simple -->
                            <div class="box-header with-border hidden-print"
                                style="background: #f8f9fa; border-bottom: 1px solid #dee2e6; padding: 15px;">
                                <div class="row">
                                    <div class="col-sm-6">
                                        <a href="ventas" class="btn btn-primary btn-block">
                                            <i class="fa fa-arrow-left"></i> Regresar a Ventas
                                        </a>
                                    </div>
                                    <div class="col-sm-6">
                                        <button class="btn btn-danger btn-block" id="generar_reporte">
                                            <i class="fa fa-file-pdf-o"></i> Generar Nota de Entrega
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Cuerpo de la factura -->
                            <div class="box-body" style="padding: 25px;">
                                <!-- Información del cliente y factura -->
                                <div class="row" style="margin-bottom: 25px;">
                                    <div class="col-sm-8">
                                        <h4
                                            style="color: #495057; margin-bottom: 15px; border-bottom: 1px solid #dee2e6; padding-bottom: 8px;">
                                            Información del Cliente
                                        </h4>
                                        <div class="row">
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <label style="font-weight: 500; color: #495057;">Cliente</label>
                                                    <input id="cliente" type="text" class="form-control"
                                                        placeholder="Nombre del cliente">
                                                </div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <label style="font-weight: 500; color: #495057;">C.I / RIF</label>
                                                    <input id="CI" type="number" class="form-control"
                                                        placeholder="Número de identificación">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="form-group">
                                            <label style="font-weight: 500; color: #495057;">Teléfono</label>
                                            <input id="telefono" type="number" class="form-control"
                                                placeholder="Número de contacto" style="width: 50%;">
                                        </div>
                                    </div>

                                    <div class="col-sm-4">
                                        <div style="border: 1px solid #dee2e6; padding: 15px; background: #f8f9fa;">
                                            <h5 style="color: #495057; margin-bottom: 15px; text-align: center;">Datos
                                                de la Nota</h5>
                                            <div style="margin-bottom: 8px;">
                                                <strong>N° de Entrega:</strong>
                                                <span id="numero_venta" style="float: right; font-weight: 500;">-</span>
                                            </div>
                                            <div style="margin-bottom: 8px;">
                                                <strong>Fecha:</strong>
                                                <span id="fecha" style="float: right; font-weight: 500;">-</span>
                                            </div>
                                            <div>
                                                <strong>Vendedor:</strong>
                                                <span class="vendedor" style="float: right; font-weight: 500;">-</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Tabla de productos -->
                                <div class="table-responsive">
                                    <table class="table table-bordered" style="margin-bottom: 25px;">
                                        <thead>
                                            <tr style="background: #e9ecef;">
                                                <th class="text-center"
                                                    style="padding: 10px; font-weight: 500; width: 100px;">
                                                    Cantidad
                                                </th>
                                                <th class="text-left" style="padding: 10px; font-weight: 500;">
                                                    Descripción
                                                </th>
                                                <th class="text-center"
                                                    style="padding: 10px; font-weight: 500; width: 120px;">
                                                    Referencia
                                                </th>
                                                <th class="text-center"
                                                    style="padding: 10px; font-weight: 500; width: 120px;">
                                                    Precio Unit.
                                                </th>
                                                <th class="text-center"
                                                    style="padding: 10px; font-weight: 500; width: 140px;">
                                                    Precio Total
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody id="cuerpo_tabla_productos">
                                            <!-- Los productos se cargarán aquí dinámicamente -->
                                        </tbody>
                                    </table>
                                </div>

                                <!-- Totales -->
                                <div class="row">
                                    <div class="col-sm-6 col-sm-offset-6">
                                        <div style="border: 1px solid #dee2e6; padding: 15px; background: #f8f9fa;">
                                            <div
                                                style="display: flex; justify-content: space-between; margin-bottom: 10px; padding-bottom: 8px; border-bottom: 1px solid #dee2e6;">
                                                <span style="font-weight: 500;">Total Items:</span>
                                                <span class="total_local" style="font-weight: 500;"><?php echo $simbolo_actual; ?> 0.00</span>
                                            </div>
                                            <div
                                                style="display: flex; justify-content: space-between; margin-bottom: 10px; padding-bottom: 8px; border-bottom: 1px solid #dee2e6;">
                                                <span style="font-weight: 500;">Descuento:</span>
                                                <span style="font-weight: 500;"><?php echo $simbolo_actual; ?> 0.00</span>
                                            </div>
                                            <div
                                                style="display: flex; justify-content: space-between; margin-bottom: 10px; padding-bottom: 8px; border-bottom: 1px solid #dee2e6;">
                                                <span style="font-weight: 500;">Total Neto:</span>
                                                <span class="total_local" style="font-weight: 500;"><?php echo $simbolo_actual; ?> 0.00</span>
                                            </div>
                                            <div style="display: flex; justify-content: space-between;">
                                                <span style="font-weight: 600;">Total a Pagar:</span>
                                                <span class="total_local" style="font-weight: 600;"><?php echo $simbolo_actual; ?> 0.00</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Firma del vendedor -->
                                <div class="row" style="margin-top: 30px;">
                                    <div class="col-sm-6">
                                        <div style="text-align: center; padding-top: 40px;">
                                            <div
                                                style="border-top: 1px solid #495057; width: 200px; margin: 0 auto; padding-top: 8px;">
                                                <strong>Firma del Cliente</strong>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div style="text-align: center;">
                                            <strong>Atendido por: </strong>
                                            <span class="vendedor">-</span>
                                            <div
                                                style="border-top: 1px solid #495057; width: 200px; margin: 8px auto 0; padding-top: 8px;">
                                                <strong>Firma del Vendedor</strong>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Footer simple -->
                            <div class="box-footer hidden-print"
                                style="background: #f8f9fa; border-top: 1px solid #dee2e6; padding: 15px;">
                                <div class="btn-group btn-group-justified">
                                    <div class="col-xs-6">
                                        <button id="cargar_productos_antiguos" type="button"
                                            class="btn btn-primary btn-block">
                                            <i class="fa fa-arrow-circle-left"></i> Productos anteriores
                                        </button>
                                    </div>
                                    <div class="col-xs-6">
                                        <button id="cargar_productos_nuevos" type="button"
                                            class="btn btn-success btn-block">
                                            Productos nuevos <i class="fa fa-arrow-circle-right"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>

    <style>
        .form-control {
            border-radius: 4px;
        }

        .table tbody tr:nth-child(even) {
            background-color: #f8f9fa;
        }

        @media print {
            .hidden-print {
                display: none !important;
            }

            .box {
                border: none !important;
                box-shadow: none !important;
            }
        }
    </style>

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

    <script>
        // Pasar la moneda local y símbolo a JavaScript
        var monedaLocal = '<?php echo $moneda_local; ?>';
        var simboloMoneda = '<?php echo $simbolo_actual; ?>';
    </script>
    <script src="./js/factura.js"></script>
</body>