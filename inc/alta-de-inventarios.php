<body class="<?php echo THEME ?> sidebar-collapse sidebar-open">
    <div class="wrapper">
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
        <link rel="stylesheet" href="./css/eac.css">

        <div class="content-wrapper" style="margin: 0;">
            <!-- Main content -->
            <section class="content">
                <div class="row">
                    <div class="col-sm-2"></div>
                    <div class="col-sm-8">
                        <div class="box box-primary"
                            style="border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); border: 1px solid #e3e6f0;">
                            <div class="box-header with-border"
                                style="background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); border-radius: 10px 10px 0 0; padding: 20px; border-bottom: 1px solid #2980b9;">
                                <h4 class="text-center" style="color: white; margin: 0; font-weight: 600; font-size: 23px;">
                                    <i class="fa fa-angle-double-up" style="margin-right: 10px;"></i>Alta de Inventarios
                                </h4>
                                <p class="text-center" style="color: #e3f2fd; margin: 5px 0 0 0; font-size: 13px;">
                                    <i class="fa fa-money" style="margin-right: 5px;"></i>Moneda:
                                    <?php echo $moneda_local . ' (' . $simbolo_actual . ')'; ?>
                                </p>
                            </div><!-- /.box-header -->
                            <div class="box-body" style="padding: 25px;">
                                <div style="margin-bottom: 20px;">
                                    <button class="form-control btn-success btn" id="terminar_alta"
                                        style="border-radius: 8px; font-weight: 600; background: linear-gradient(135deg, btn-success); border: none; transition: all 0.3s;">
                                        <i class="fa fa-check-circle" style="margin-right: 8px;"></i>Terminar Alta
                                    </button>
                                </div>

                                <div class="form-group">
                                    <label for="codigo_producto"
                                        style="font-weight: 600; color: #495057; margin-bottom: 8px;">
                                        <i class="fa fa-search" style="margin-right: 8px; color: #4a5568;"></i>Buscar
                                        Producto
                                    </label>
                                    <input type="text" id="codigo_producto" class="form-control"
                                        placeholder="Escribe el nombre o código del producto..."
                                        style="border-radius: 8px; border: 1.5px solid #e3e6f0; padding: 12px 15px; transition: all 0.3s;">
                                </div>

                                <br>
                                <div class="table-responsive" id="contenedor_tabla"
                                    style="border: 1px solid #e3e6f0; border-radius: 8px; padding: 15px; background-color: #f8f9fa;">
                                    <p class="text-muted text-center" style="margin: 20px 0;">
                                        <i class="fa fa-info-circle" style="margin-right: 5px;"></i>
                                        Los productos encontrados aparecerán aquí
                                    </p>
                                </div>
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
            border-color: #4a5568 !important;
            box-shadow: 0 0 0 0.2rem rgba(74, 85, 104, 0.15) !important;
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

        #contenedor_tabla {
            min-height: 200px;
            transition: all 0.3s ease;
        }

        #contenedor_tabla:hover {
            border-color: #4a5568 !important;
        }

        .moneda-info {
            background: #e8f5e8;
            border-left: 4px solid #28a745;
            padding: 8px 12px;
            margin-bottom: 15px;
            border-radius: 4px;
            font-size: 13px;
        }
    </style>

    <script>
        // Pasar la moneda local a JavaScript
        var monedaLocal = '<?php echo $moneda_local; ?>';
        var simboloMoneda = '<?php echo $simbolo_actual; ?>';

        $(document).ready(function () {
            // Efecto sutil al interactuar con el buscador
            $('#codigo_producto').on('focus', function () {
                $(this).css('border-color', '#4a5568');
            });

            $('#codigo_producto').on('blur', function () {
                $(this).css('border-color', '#e3e6f0');
            });

            // Efecto hover en el botón
            $('#terminar_alta').hover(
                function () {
                    $(this).css('transform', 'translateY(-1px)');
                },
                function () {
                    $(this).css('transform', 'translateY(0)');
                }
            );
        });
    </script>

    <script src="./lib/eac.js"></script>
    <script src="./js/alta-de-inventarios.js"></script>
</body>