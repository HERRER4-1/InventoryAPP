<body class="<?php echo THEME ?> sidebar-collapse sidebar-open">
    <div class="wrapper" style="background-color: #ecf0f5;">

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
                        <div class="box box-primary">
                            <div class="box-header with-border">
                                <h3 class="box-title text-center">
                                    <i class="fa fa-exchange"></i> Tasas de Cambio - Monedas Latinoamericanas
                                </h3>
                            </div><!-- /.box-header -->
                            <div class="box-body">
                                <!-- Precio actual del dólar -->
                                <div class="row" style="margin-bottom: 20px;">
                                    <div class="col-sm-12">
                                        <div class="info-box bg-green">
                                            <span class="info-box-icon"><i class="fa fa-dollar"></i></span>
                                            <div class="info-box-content">
                                                <span class="info-box-text">Tasa de Cambio Actual</span>
                                                <span class="info-box-number">1 USD = Tu Moneda. <?php echo $precio_dolar; ?></span>
                                                <div class="progress">
                                                    <div class="progress-bar" style="width: 100%"></div>
                                                </div>
                                                <span class="progress-description">
                                                    Precio base para todas las conversiones
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <form method="POST">
                                    <h4 style="border-bottom: 1px solid #eee; padding-bottom: 10px; margin-bottom: 20px;">
                                        <i class="fa fa-cog"></i> Configurar Tasas vs Dólar
                                    </h4>
                                    
                                    <div class="row">
                                        <!-- Monedas Latinoamericanas -->
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="precio_dolar">
                                                    <i class="fa fa-usd"></i> Bolívar (VES)
                                                </label>
                                                <div class="input-group">
                                                    <span class="input-group-addon">Bs.</span>
                                                    <input class="form-control" type="number" name="precio_dolar" step="0.0001" 
                                                           placeholder="1 USD en Bs." value="<?php echo $precio_dolar; ?>" required>
                                                    <span class="input-group-addon">= 1 USD</span>
                                                </div>
                                                <small class="text-muted">Tasa local de referencia</small>
                                            </div>

                                            <div class="form-group">
                                                <label for="precio_sol">
                                                    <i class="fa fa-sun-o"></i> Sol Peruano (PEN)
                                                </label>
                                                <div class="input-group">
                                                    <span class="input-group-addon">PEN</span>
                                                    <input class="form-control" type="number" name="precio_sol" step="0.0001" 
                                                           placeholder="1 USD en PEN">
                                                    <span class="input-group-addon">= 1 USD</span>
                                                </div>
                                                <small class="text-muted">Ej: 3.75 PEN = 1 USD</small>
                                            </div>

                                            <div class="form-group">
                                                <label for="precio_peso_col">
                                                    <i class="fa fa-money"></i> Peso Colombiano (COP)
                                                </label>
                                                <div class="input-group">
                                                    <span class="input-group-addon">COP</span>
                                                    <input class="form-control" type="number" name="precio_peso_col" step="0.0001" 
                                                           placeholder="1 USD en COP">
                                                    <span class="input-group-addon">= 1 USD</span>
                                                </div>
                                                <small class="text-muted">Ej: 3900 COP = 1 USD</small>
                                            </div>

                                            <div class="form-group">
                                                <label for="precio_peso_chileno">
                                                    <i class="fa fa-money"></i> Peso Chileno (CLP)
                                                </label>
                                                <div class="input-group">
                                                    <span class="input-group-addon">CLP</span>
                                                    <input class="form-control" type="number" name="precio_peso_chileno" step="0.0001" 
                                                           placeholder="1 USD en CLP">
                                                    <span class="input-group-addon">= 1 USD</span>
                                                </div>
                                                <small class="text-muted">Ej: 850 CLP = 1 USD</small>
                                            </div>
                                        </div>

                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="precio_peso_arg">
                                                    <i class="fa fa-money"></i> Peso Argentino (ARS)
                                                </label>
                                                <div class="input-group">
                                                    <span class="input-group-addon">ARS</span>
                                                    <input class="form-control" type="number" name="precio_peso_arg" step="0.0001" 
                                                           placeholder="1 USD en ARS">
                                                    <span class="input-group-addon">= 1 USD</span>
                                                </div>
                                                <small class="text-muted">Ej: 350 ARS = 1 USD</small>
                                            </div>

                                            <div class="form-group">
                                                <label for="precio_quetzal">
                                                    <i class="fa fa-money"></i> Quetzal Guatemalteco (GTQ)
                                                </label>
                                                <div class="input-group">
                                                    <span class="input-group-addon">GTQ</span>
                                                    <input class="form-control" type="number" name="precio_quetzal" step="0.0001" 
                                                           placeholder="1 USD en GTQ">
                                                    <span class="input-group-addon">= 1 USD</span>
                                                </div>
                                                <small class="text-muted">Ej: 7.80 GTQ = 1 USD</small>
                                            </div>

                                            <div class="form-group">
                                                <label for="precio_real">
                                                    <i class="fa fa-money"></i> Real Brasileño (BRL)
                                                </label>
                                                <div class="input-group">
                                                    <span class="input-group-addon">BRL</span>
                                                    <input class="form-control" type="number" name="precio_real" step="0.0001" 
                                                           placeholder="1 USD en BRL">
                                                    <span class="input-group-addon">= 1 USD</span>
                                                </div>
                                                <small class="text-muted">Ej: 5.20 BRL = 1 USD</small>
                                            </div>

                                            <div class="form-group">
                                                <label for="precio_peso_mex">
                                                    <i class="fa fa-money"></i> Peso Mexicano (MXN)
                                                </label>
                                                <div class="input-group">
                                                    <span class="input-group-addon">MXN</span>
                                                    <input class="form-control" type="number" name="precio_peso_mex" step="0.0001" 
                                                           placeholder="1 USD en MXN">
                                                    <span class="input-group-addon">= 1 USD</span>
                                                </div>
                                                <small class="text-muted">Ej: 20.50 MXN = 1 USD</small>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-sm-12">
                                            <button type="submit" name="enviar" class="btn btn-primary btn-block btn-lg">
                                                <i class="fa fa-save"></i> Guardar Todas las Tasas
                                            </button>
                                        </div>
                                    </div>
                                </form>

                                <!-- Calculadora de conversiones -->
                                <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee;">
                                    <h4>
                                        <i class="fa fa-calculator"></i> Calculadora de Divisas
                                    </h4>
                                    <div class="row">
                                        <div class="col-sm-3">
                                            <div class="form-group">
                                                <label>Cantidad:</label>
                                                <input type="number" class="form-control" id="cantidad_convertir" placeholder="Ej: 100" value="1" step="0.01">
                                            </div>
                                        </div>
                                        <div class="col-sm-3">
                                            <div class="form-group">
                                                <label>De:</label>
                                                <select class="form-control" id="moneda_origen">
                                                    <option value="USD">Dólar Americano (USD)</option>
                                                    <option value="VES" selected>Bolívar (VES)</option>
                                                    <option value="PEN">Sol Peruano (PEN)</option>
                                                    <option value="COP">Peso Colombiano (COP)</option>
                                                    <option value="CLP">Peso Chileno (CLP)</option>
                                                    <option value="ARS">Peso Argentino (ARS)</option>
                                                    <option value="GTQ">Quetzal (GTQ)</option>
                                                    <option value="BRL">Real Brasileño (BRL)</option>
                                                    <option value="MXN">Peso Mexicano (MXN)</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-sm-3">
                                            <div class="form-group">
                                                <label>A:</label>
                                                <select class="form-control" id="moneda_destino">
                                                    <option value="USD" selected>Dólar Americano (USD)</option>
                                                    <option value="VES">Bolívar (VES)</option>
                                                    <option value="PEN">Sol Peruano (PEN)</option>
                                                    <option value="COP">Peso Colombiano (COP)</option>
                                                    <option value="CLP">Peso Chileno (CLP)</option>
                                                    <option value="ARS">Peso Argentino (ARS)</option>
                                                    <option value="GTQ">Quetzal (GTQ)</option>
                                                    <option value="BRL">Real Brasileño (BRL)</option>
                                                    <option value="MXN">Peso Mexicano (MXN)</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-sm-3">
                                            <div class="form-group">
                                                <label>&nbsp;</label>
                                                <button class="btn btn-info btn-block" onclick="calcularConversion()" style="margin-top: 2px;">
                                                    <i class="fa fa-calculator"></i> Calcular
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-sm-12">
                                            <div id="resultado_conversion" style="padding: 15px; background: #f8f9fa; border-radius: 4px; border-left: 4px solid #007bff;">
                                                <strong>Resultado: </strong><span id="texto_resultado">Ingrese los valores y haga clic en Calcular</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Resumen de tasas actuales -->
                                <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee;">
                                    <h4>
                                        <i class="fa fa-list"></i> Resumen de Tasas Actuales
                                    </h4>
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Moneda</th>
                                                    <th>Símbolo</th>
                                                    <th>Tasa vs USD</th>
                                                    <th>1 USD equivale a</th>
                                                </tr>
                                            </thead>
                                            <tbody id="resumen_tasas">
                                                <tr>
                                                    <td>Bolívar Venezolano</td>
                                                    <td>VES</td>
                                                    <td>Bs. <?php echo $precio_dolar; ?></td>
                                                    <td>1 USD = Bs. <?php echo $precio_dolar; ?></td>
                                                </tr>
                                                <!-- Las otras monedas se cargarán dinámicamente -->
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div><!-- /.box-body -->
                        </div><!-- /.box -->
                    </div><!-- /.col -->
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

    <script>
        // Tasas de cambio de ejemplo (deberían venir de la base de datos)
        var tasas = {
            'USD': 1,
            'VES': <?php echo $precio_dolar; ?>,
            'PEN': 3.75,    // 1 USD = 3.75 PEN
            'COP': 3900,    // 1 USD = 3900 COP
            'CLP': 850,     // 1 USD = 850 CLP
            'ARS': 350,     // 1 USD = 350 ARS
            'GTQ': 7.80,    // 1 USD = 7.80 GTQ
            'BRL': 5.20,    // 1 USD = 5.20 BRL
            'MXN': 20.50    // 1 USD = 20.50 MXN
        };

        function calcularConversion() {
            var cantidad = parseFloat($('#cantidad_convertir').val()) || 0;
            var monedaOrigen = $('#moneda_origen').val();
            var monedaDestino = $('#moneda_destino').val();
            
            if (cantidad <= 0) {
                $('#texto_resultado').html('<span style="color: #dc3545;">Ingrese una cantidad válida</span>');
                return;
            }
            
            // Convertir a dólares primero
            var enDolares = cantidad / tasas[monedaOrigen];
            // Convertir de dólares a la moneda destino
            var resultado = enDolares * tasas[monedaDestino];
            
            var texto = cantidad.toFixed(2) + ' ' + monedaOrigen + ' = ' + resultado.toFixed(2) + ' ' + monedaDestino;
            var textoDolares = ' (' + enDolares.toFixed(2) + ' USD)';
            
            $('#texto_resultado').html('<strong>' + texto + '</strong>' + textoDolares);
        }

        // Calcular automáticamente al cambiar valores
        $(document).ready(function() {
            $('#cantidad_convertir, #moneda_origen, #moneda_destino').change(calcularConversion);
            calcularConversion(); // Calcular al cargar la página
        });
    </script>
</body>