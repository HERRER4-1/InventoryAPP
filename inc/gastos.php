<?php
session_start();
if (!isset($_SESSION)) {
    exit("<script>window.location.href = '../';</script>");
}

// Obtener moneda local
require_once 'modulos/db.php';
require_once 'modulos/ventas/ventas.php';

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
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Registrar Gasto</title>
</head>

<body class="<?php echo isset($_SESSION['theme']) ? $_SESSION['theme'] : 'skin-blue'; ?> sidebar-collapse sidebar-open">
    <div class="wrapper">
        <!-- Content Wrapper -->
        <div class="content-wrapper" style="margin: 0;">
            <!-- Main content -->
            <section class="content">
                <div class="row">
                    <div class="col-md-8 col-md-offset-2">
                        <div class="box box-primary"
                            style="border-radius: 15px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); border: 1px solid #e3e6f0;">
                            <div class="box-header with-border"
                                style="background:linear-gradient(135deg, #297fb9d4, #1d699cff); border-radius: 5px; padding: 20px;">
                                <h4 class="text-center" style="color: white; margin: 0; font-weight: 600;">
                                    <i class="fa fa-plus-circle" style="margin-right: 8px;"></i>
                                    Registrar Nuevo Gasto (<?php echo $moneda_local . ' ' . $simbolo_actual; ?>)
                                </h4>
                            </div>
                            <div class="box-body" style="padding: 25px;">
                                <div id="contenedor_form">
                                    <div class="form-group">
                                        <label for="importe"
                                            style="font-weight: 600; color: #495057; margin-bottom: 8px;">
                                            <i class="fa fa-dollar-sign" style="margin-right: 6px; color: #4e73df;"></i>
                                            Importe (<?php echo $simbolo_actual; ?>)
                                        </label>
                                        <input data-requerido="true" type="number" step="0.01" id="importe"
                                            class="form-control" placeholder="Ej: 150.00 <?php echo $simbolo_actual; ?>"
                                            style="border-radius: 8px; border: 1.5px solid #e3e6f0; padding: 10px 15px; transition: all 0.3s;">
                                    </div>
                                    <div class="form-group">
                                        <label for="concepto"
                                            style="font-weight: 600; color: #495057; margin-bottom: 8px;">
                                            <i class="fa fa-tag" style="margin-right: 6px; color: #4e73df;"></i>Concepto
                                        </label>
                                        <input data-requerido="true" type="text" id="concepto" class="form-control"
                                            placeholder="¿En qué se gastó? Ej: Material de oficina"
                                            style="border-radius: 8px; border: 1.5px solid #e3e6f0; padding: 10px 15px; transition: all 0.3s;">
                                    </div>
                                    <div class="form-group">
                                        <label for="descripcion"
                                            style="font-weight: 600; color: #495057; margin-bottom: 8px;">
                                            <i class="fa fa-align-left"
                                                style="margin-right: 6px; color: #4e73df;"></i>Descripción
                                        </label>
                                        <input data-requerido="true" type="text" id="descripcion" class="form-control"
                                            placeholder="Detalles adicionales del gasto realizado"
                                            style="border-radius: 8px; border: 1.5px solid #e3e6f0; padding: 10px 15px; transition: all 0.3s;">
                                    </div>
                                    <div class="form-group">
                                        <label for="no_remision"
                                            style="font-weight: 600; color: #495057; margin-bottom: 8px;">
                                            <i class="fa fa-file-invoice"
                                                style="margin-right: 6px; color: #4e73df;"></i>N° Remisión (Opcional)
                                        </label>
                                        <input type="text" id="no_remision" class="form-control"
                                            placeholder="Número de remisión o factura"
                                            style="border-radius: 8px; border: 1.5px solid #e3e6f0; padding: 10px 15px; transition: all 0.3s;">
                                    </div>
                                </div>
                                <button id="guardar_gasto" class="btn btn-success form-control">
                                    <i class="fa fa-save" style="margin-right: 8px;"></i>Guardar Gasto
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>

    <!-- SCRIPTS -->
    <script src="./public/plugins/jQuery/jQuery-2.1.3.min.js"></script>
    <script src="./public/bootstrap/js/bootstrap.min.js" type="text/javascript"></script>
    <script src="./public/plugins/slimScroll/jquery.slimscroll.min.js" type="text/javascript"></script>
    <script src='./public/plugins/fastclick/fastclick.min.js'></script>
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

        /* Estilos para mostrar moneda */
        .moneda-info {
            background-color: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
            border-left: 4px solid #4e73df;
        }
    </style>

    <script src="./js/gastos.js"></script>

    <script>
        // Pasar la moneda a JavaScript si es necesario
        var monedaActual = '<?php echo $moneda_local; ?>';
        var simboloMoneda = '<?php echo $simbolo_actual; ?>';

        // Opcional: agregar el símbolo automáticamente al campo de importe
        $(document).ready(function () {
            $('#importe').on('focus', function () {
                $(this).attr('placeholder', 'Ej: 150.00 ' + simboloMoneda);
            });
        });
    </script>
</body>

</html>