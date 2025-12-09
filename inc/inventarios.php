<body class="<?php echo THEME ?> sidebar-collapse sidebar-open">
    <div class="wrapper">

        <?php
        if (!isset($_SESSION))
            exit("<script>window.location.href = '../';</script>");
        ?>
        <?php if ($_SESSION["administrador"] !== 1)
            exit('<h1 class="text-center">Lo sentimos, solamente el administrador puede ver esta sección<br><br><i class="fa fa-hand-paper-o fa-4x"></i></h1>');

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

        <!-- Right side column. Contains the navbar and content of the page -->
        <div class="content-wrapper" style="margin: 0;">
            <!-- Main content -->
            <section class="content">
                <div class="row">
                    <div class="col-sm-4"></div>
                    <!-- Inventario -->
                    <div class="col-xs-12" id="inventory">
                        <div class="box box-primary">
                            <div class="box-header with-border">
                                <div class="row">
                                    <div class="col-xs-12 col-sm-9" style="margin-bottom:1em;">
                                        <div class="input-group">
                                            <span class="input-group-addon"><i class="fa fa-search"></i></span>
                                            <input type="text" id="buscar_producto" class="form-control"
                                                placeholder="Buscar producto por id o nombre">
                                        </div>
                                    </div>
                                    <div class="col-xs-12 col-sm-3">
                                        <button id="agregar_producto" class="btn btn-success btn-block"
                                            style="overflow: hidden;">
                                            <i class="fa fa-plus-circle"></i> Agregar Producto
                                        </button>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-xs-12 text-center" style="margin-top: 10px;">
                                        <small class="text-muted">
                                            <i class="fa fa-money"></i> Moneda actual:
                                            <?php echo $moneda_local . ' (' . $simbolo_actual . ')'; ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                            <div class="box-body">
                                <div class="alert alert-success alert-dismissable hidden" id="alertsuccess">
                                    <button type="button" class="close" data-dismiss="alert"
                                        aria-hidden="true">×</button>
                                    <h4><i class="icon fa fa-check"></i> ¡Éxito!</h4>
                                    <p>El producto ha sido agregado satisfactoriamente a la base de datos.</p>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-striped table-hover table-bordered table-condensed">
                                        <thead>
                                            <tr>
                                                <th class="text-center">Código</th>
                                                <th class="text-center">Nombre</th>
                                                <th class="text-center">P.Compra (<?php echo $simbolo_actual; ?>)</th>
                                                <th class="text-center">P.Venta (<?php echo $simbolo_actual; ?>)</th>
                                                <th class="text-center">Utilidad (<?php echo $simbolo_actual; ?>)</th>
                                                <th class="text-center">Existencia</th>
                                                <th class="text-center">Stock Mín.</th>
                                                <th class="text-center">Unidad</th>
                                                <th class="text-center">Rubro</th>
                                                <th class="text-center" style="width: 12em;">Opciones</th>
                                            </tr>
                                        </thead>
                                        <tbody id="cuerpo_tabla_productos">
                                            <!-- Los botones de opciones se generarán dinámicamente aquí -->
                                        </tbody>
                                    </table>
                                </div>
                            </div><!-- /.box-body -->
                            <div class="box-footer">
                                <div class="row">
                                    <div class="col-xs-12">
                                        <nav aria-label="Paginación de productos" style="text-align: center;">
                                            <ul class="pagination pagination-sm no-margin" id="pagination_inventory">
                                                <!-- La paginación se generará automáticamente aquí -->
                                            </ul>
                                            <small><i>paginación</i></small>
                                        </nav>
                                    </div>
                                </div>
                            </div><!-- /.box-footer -->
                        </div><!-- /.box -->
                    </div>
                    <!-- Inventario -->

                </div><!-- /.row -->
            </section><!-- /.content -->
        </div>
    </div>

    <!--
#################Comienzan los modales
-->

    <!-- Modal para Agregar/Editar Producto -->
    <div id="modal_agregar_producto" class="modal fade" role="dialog">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title" id="modal_titulo">Registrar nuevo producto</h4>
                    <small class="text-muted">Precios en
                        <?php echo $moneda_local . ' (' . $simbolo_actual . ')'; ?></small>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-xs-12">
                            <div class="box box-primary">
                                <div class="box-body">
                                    <div class="form-group">
                                        <label for="modal_id_producto">Id del producto</label>
                                        <input data-requerido="true" class="form-control" type="text"
                                            id="modal_id_producto" placeholder="Id del producto">
                                    </div>
                                    <div class="form-group">
                                        <label for="modal_nombre_producto">Nombre del producto</label>
                                        <input data-requerido="true" class="form-control" type="text"
                                            id="modal_nombre_producto"
                                            placeholder="Ej: Coca-Cola 2L, Tomate, Arroz (a granel)">
                                        <small class="text-muted">Para productos empaquetados: incluya el tamaño (ej:
                                            Coca-Cola 2L). Para productos a granel: solo el nombre (ej: Arroz).</small>
                                    </div>
                                    <div class="form-group">
                                        <label for="modal_precio_compra">Precio de compra
                                            (<?php echo $simbolo_actual; ?>)</label>
                                        <input data-requerido="true" class="form-control" type="number"
                                            id="modal_precio_compra" placeholder="Precio de compra" step="0.01">
                                    </div>
                                    <div class="row">
                                        <div class="form-group col-sm-12">
                                            <label for="modal_precio_venta">Precio de venta
                                                (<?php echo $simbolo_actual; ?>)</label>
                                            <input data-toggle="tooltip"
                                                title="El precio de venta no puede ser menor que el precio de compra."
                                                data-placement="top" data-requerido="true" class="form-control"
                                                type="number" id="modal_precio_venta" placeholder="Precio de venta"
                                                step="0.01">
                                        </div>
                                        <div class="form-group" style="display: none;">
                                            <label for="modal_porcentaje_utilidad">Porcentaje de utilidad</label>
                                            <input data-toggle="tooltip" class="form-control" type="number"
                                                id="modal_porcentaje_utilidad" placeholder="Porcentaje de utilidad"
                                                step="0.01">
                                        </div>
                                        <div class="credito checkbox col-sm-12">
                                            <label>
                                                <input type="checkbox" id="modal_chkPorcentaje"> Porcentaje de Utilidad
                                            </label>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <p style="display: none;" class="h5"><strong>Utilidad:
                                            </strong><?php echo $simbolo_actual; ?> <span
                                                id="modal_mostrar_utilidad"></span></p>
                                    </div>
                                    <div class="form-group">
                                        <label for="modal_inventario" id="modal_label_inventario">Inventario
                                            inicial</label>
                                        <input data-requerido="true" class="form-control" type="number"
                                            id="modal_inventario" placeholder="Inventario inicial">
                                    </div>
                                    <div class="form-group">
                                        <label for="modal_unidad">Unidad de medida</label>
                                        <select class="form-control" id="modal_unidad">
                                            <option value="unidad">Unidad (piezas)</option>
                                            <option value="kg">Kilogramos (kg)</option>
                                            <option value="g">Gramos (g)</option>
                                            <option value="lb">Libras (lb)</option>
                                            <option value="oz">Onzas (oz)</option>
                                            <option value="lt">Litros (lt)</option>
                                            <option value="ml">Mililitros (ml)</option>
                                            <option value="m">Metros (m)</option>
                                            <option value="cm">Centímetros (cm)</option>
                                            <option value="mm">Milímetros (mm)</option>
                                            <option value="m2">Metros cuadrados (m²)</option>
                                            <option value="m3">Metros cúbicos (m³)</option>
                                            <option value="paq">Paquete</option>
                                            <option value="caja">Caja</option>
                                            <option value="par">Par</option>
                                            <option value="docena">Docena</option>
                                            <option value="cien">Ciento</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="modal_stock">Cantidad en stock</label>
                                        <input data-requerido="true" class="form-control" type="number" id="modal_stock"
                                            placeholder="Cantidad mínima que puede existir">
                                    </div>
                                    <div class="form-group">
                                        <label for="modal_familia">Categoría / Rubro</label>
                                        <input data-requerido="true" class="form-control" type="text" id="modal_familia"
                                            placeholder="Ej: Bebidas, Verduras, Lácteos, Carnes">
                                        <small class="text-muted">Agrupa productos similares para reportes y
                                            búsquedas</small>
                                    </div>
                                    <div class="row">
                                        <div class="col-xs-12">
                                            <div style="display: none;" class="text-center alert alert-success">
                                                <p id="modal_mostrar_resultados"></p>
                                            </div>
                                        </div>
                                    </div>
                                </div><!-- /.box-body -->
                            </div><!-- /.box -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <div class="row">
                        <div class="col-xs-6">
                            <button id="modal_guardar_producto" class="form-control btn btn-success">Guardar</button>
                        </div>
                        <div class="col-xs-6">
                            <button type="button" class="form-control btn btn-danger"
                                data-dismiss="modal">Cancelar</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="modal_confirmar" class="modal fade" role="dialog">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Confirmar</h4>
                </div>
                <div class="modal-body">
                    <p class="h5">¿Realmente deseas eliminar el producto? Esta opción no se puede deshacer.</p>
                </div>
                <div class="modal-footer">
                    <div class="row">
                        <div class="col-xs-12">
                            <div hidden="hidden" class="alert">
                                <span id="mostrar_resultados_eliminar"></span>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-xs-6">
                            <button id="eliminar_producto" class="form-control btn btn-danger">
                                <i class="fa fa-trash"></i> Eliminar
                            </button>
                        </div>
                        <div class="col-xs-6">
                            <button id="cancelar_confirmacion_eliminar" data-dismiss="modal"
                                class="form-control btn btn-warning">
                                <i class="fa fa-times"></i> Cancelar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <div id="modal_agregar_piezas" class="modal fade" role="dialog">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Agregar piezas</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="numero_piezas_agregar">Ingresa el número de piezas que quieres agregar</label>
                        <input class="form-control" placeholder="Ingresa el número de piezas que quieres agregar"
                            type="number" id="numero_piezas_agregar">
                    </div>
                </div>
                <div class="modal-footer">
                    <div class="row">
                        <div class="col-xs-12">
                            <div hidden="hidden" class="alert text-center">
                                <span id="mostrar_resultados_agregar_piezas"></span>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-xs-12">
                            <button id="agregar_piezas" class="form-control btn btn-success">
                                <i class="fa fa-plus"></i> Agregar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="modal_dar_baja" class="modal fade" role="dialog">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Dar de baja</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="numero_piezas_baja">Ingresa el número de piezas que quieres dar de baja</label>
                        <input class="form-control" placeholder="Ingresa el número de piezas que quieres dar de baja"
                            type="number" id="numero_piezas_baja">
                    </div>
                    <div class="form-group">
                        <label for="motivo_baja">Razón de baja</label>
                        <textarea style="resize: none;" class="form-control" placeholder="Razón de baja" type="number"
                            id="motivo_baja" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <div class="row">
                        <div class="col-xs-12">
                            <div hidden="hidden" class="alert text-center">
                                <span id="mostrar_resultados_dar_baja"></span>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-xs-12">
                            <button id="dar_baja" class="form-control btn btn-warning">
                                <i class="fa fa-minus-circle"></i> Dar de baja
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>
        // Pasar la moneda local a JavaScript
        var monedaLocal = '<?php echo $moneda_local; ?>';
        var simboloMoneda = '<?php echo $simbolo_actual; ?>';
    </script>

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

    <!-- Estilos personalizados para los botones de opciones -->
    <style>
        /* Estilos modernos para botones de opciones - TAMAÑO PEQUEÑO */
        .btn-actions {
            display: flex;
            gap: 4px;
            /* CAMBIAR ESTE VALOR PARA AJUSTAR ESPACIADO ENTRE BOTONES */
            justify-content: center;
            flex-wrap: nowrap;
            padding: 2px;
        }

        .btn-action {
            border: none;
            border-radius: 6px;
            /* CAMBIAR ESTE VALOR PARA AJUSTAR REDONDEZ DE ESQUINAS */
            padding: 5px 6px;
            /* CAMBIAR ESTOS VALORES PARA AJUSTAR TAMAÑO INTERNO */
            font-size: 11px;
            /* CAMBIAR ESTE VALOR PARA AJUSTAR TAMAÑO DE TEXTO */
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.15);
            min-width: 28px;
            /* CAMBIAR ESTE VALOR PARA ANCHO MÍNIMO */
            height: 28px;
            /* CAMBIAR ESTE VALOR PARA ALTURA */
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }

        .btn-action:hover {
            transform: translateY(-2px);
            /* CAMBIAR ESTE VALOR PARA AJUSTAR ELEVACIÓN EN HOVER */
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        .btn-action:active {
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.15);
        }

        .btn-action::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.5s;
        }

        .btn-action:hover::before {
            left: 100%;
        }

        /* SOBREESCRIBIR COLORES DE BOOTSTRAP CON NUESTROS GRADIENTES */
        .btn-action.btn-danger {
            background: linear-gradient(135deg, #e74c3c, #c0392b) !important;
            color: white !important;
            border: none !important;
        }

        .btn-action.btn-warning {
            background: linear-gradient(135deg, #f39c12, #e67e22) !important;
            color: white !important;
            border: none !important;
        }

        .btn-action.btn-success {
            background: linear-gradient(135deg, #27ae60, #229954) !important;
            color: white !important;
            border: none !important;
        }

        .btn-action.btn-info {
            background: linear-gradient(135deg, #3498db, #2980b9) !important;
            color: white !important;
            border: none !important;
        }

        .btn-action.btn-danger:hover {
            background: linear-gradient(135deg, #c0392b, #a93226) !important;
        }

        .btn-action.btn-warning:hover {
            background: linear-gradient(135deg, #e67e22, #d35400) !important;
        }

        .btn-action.btn-success:hover {
            background: linear-gradient(135deg, #229954, #1e8449) !important;
        }

        .btn-action.btn-info:hover {
            background: linear-gradient(135deg, #2980b9, #2471a3) !important;
        }

        .btn-action i {
            font-size: 12px;
            /* CAMBIAR ESTE VALOR PARA TAMAÑO DE ICONOS */
            margin: 0;
            transition: transform 0.3s ease;
        }

        .btn-action:hover i {
            transform: scale(1.1);
        }

        /* Tooltip moderno */
        .btn-action[title] {
            position: relative;
        }

        .btn-action[title]:hover::after {
            content: attr(title);
            position: absolute;
            bottom: -40px;
            /* CAMBIAR ESTE VALOR PARA POSICIÓN DEL TOOLTIP */
            left: 50%;
            transform: translateX(-50%);
            background: rgba(51, 51, 51, 0.95);
            color: white;
            padding: 6px 12px;
            /* CAMBIAR ESTOS VALORES PARA TAMAÑO DEL TOOLTIP */
            border-radius: 4px;
            font-size: 11px;
            /* CAMBIAR ESTE VALOR PARA TEXTO DEL TOOLTIP */
            font-weight: 500;
            white-space: nowrap;
            z-index: 1000;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(10px);
            animation: tooltipFade 0.3s ease;
        }

        .btn-action[title]:hover::before {
            content: '';
            position: absolute;
            bottom: -8px;
            /* CAMBIAR ESTE VALOR PARA POSICIÓN DE LA FLECHA */
            left: 50%;
            transform: translateX(-50%);
            border: 3px solid transparent;
            /* CAMBIAR ESTE VALOR PARA TAMAÑO DE FLECHA */
            border-bottom-color: rgba(214, 216, 223, 0.95);
            z-index: 1001;
        }

        @keyframes tooltipFade {
            from {
                opacity: 0;
                transform: translateX(-50%) translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateX(-50%) translateY(0);
            }
        }

        /* Efecto de pulso al hacer hover */
        @keyframes pulseGlow {
            0% {
                box-shadow: 0 0 0 0 rgba(52, 152, 219, 0.4);
            }

            70% {
                box-shadow: 0 0 0 4px rgba(52, 152, 219, 0);
                /* CAMBIAR ESTE VALOR PARA TAMAÑO DEL GLOW */
            }

            100% {
                box-shadow: 0 0 0 0 rgba(52, 152, 219, 0);
            }
        }

        .btn-action:hover {
            animation: pulseGlow 1.5s infinite;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .btn-actions {
                gap: 3px;
                /* ESPACIADO MÁS PEQUEÑO EN MÓVILES */
            }

            .btn-action {
                min-width: 26px;
                /* TAMAÑO MÁS PEQUEÑO EN MÓVILES */
                height: 26px;
                padding: 4px 5px;
            }

            .btn-action i {
                font-size: 11px;
                /* ICONOS MÁS PEQUEÑOS EN MÓVILES */
            }

            .btn-action[title]:hover::after {
                font-size: 10px;
                /* TOOLTIP MÁS PEQUEÑO EN MÓVILES */
                padding: 4px 8px;
            }
        }

        /* Estilos para paginación */
        #pagination_inventory {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            margin: 0;
            padding: 10px 0;
        }

        #pagination_inventory .page-item {
            margin: 0 2px;
        }

        #pagination_inventory .page-link {
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 5px 10px;
            font-size: 14px;
            color: #333;
            background-color: #fff;
            transition: all 0.3s ease;
            min-width: 35px;
            text-align: center;
        }

        #pagination_inventory .page-link:hover {
            background-color: #f5f5f5;
            color: #23527c;
            border-color: #ddd;
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        #pagination_inventory .page-item.active .page-link {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            border-color: #2980b9;
            font-weight: bold;
            box-shadow: 0 2px 4px rgba(41, 128, 185, 0.3);
        }

        #pagination_inventory .page-item.disabled .page-link {
            color: #999;
            background-color: #f8f9fa;
            border-color: #ddd;
            cursor: not-allowed;
            opacity: 0.6;
        }

        /* Asegurar que siempre sea visible */
        #pagination_inventory:empty {
            display: none;
        }

        #pagination_inventory:not(:empty) {
            display: flex;
        }

        /* Responsive */
        @media (max-width: 768px) {
            #pagination_inventory .page-link {
                padding: 4px 8px;
                font-size: 12px;
                min-width: 30px;
            }

            #pagination_inventory .page-item {
                margin: 0 1px;
            }
        }
    </style>

    <script type="text/javascript" src="./js/inventarios.js"></script>
    <script type="text/javascript" src="./lib/np.js"></script>