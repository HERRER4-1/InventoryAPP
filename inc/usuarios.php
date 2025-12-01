<body class="<?php echo THEME ?> sidebar-collapse sidebar-open">
    <div class="wrapper">

        <?php
        if (!isset($_SESSION))
            exit("<script>window.location.href = '../';</script>");
        if ($_SESSION["administrador"] !== 1)
            exit('<div class="content-wrapper text-center" style="margin: 0; padding: 50px;">
                    <h3>Acceso Restringido</h3>
                    <p>Solamente el administrador puede ver esta sección</p>
                    <i class="fa fa-lock fa-3x text-muted"></i>
                  </div>');
        ?>

        <div class="content-wrapper" style="margin: 0;">
            <section class="content">
                <div class="row">
                    <div class="col-md-10 col-md-offset-1">
                        <!-- Panel Principal -->
                        <div class="box box-default">
                            <div class="box-header">
                                <h3 class="box-title" style="font-size: 18px; font-weight: 600;">
                                    <i class="fa fa-users"></i> Gestión de Usuarios
                                </h3>
                                <div class="box-tools">
                                    <button id="nuevo" class="btn btn-primary" style="padding: 6px 15px;">
                                        <i class="fa fa-plus"></i> Agregar Usuario
                                    </button>
                                </div>
                            </div>
                            <div class="box-body">
                                <div class="table-responsive">
                                    <table id="tabla-contenedora" class="table table-bordered table-hover">
                                        <thead>
                                            <tr class="active">
                                                <th style="width: 40%;">Usuario</th>
                                                <th style="width: 30%;">Privilegios</th>
                                                <th style="width: 30%; text-align: center;">Opciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <!-- Los datos se cargarán aquí -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>

    <!-- Modal Registrar Usuario -->
    <div id="modal_formulario" class="modal fade" role="dialog">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Registrar usuario</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="usuario">Nombre</label>
                        <input type="text" id="usuario" placeholder="Nombre" class="form-control">
                        <small class="text-muted">El nombre de usuario debe tener entre 4 y 12 caracteres, puede
                            contener letras, números (excepto al inicio) y guiones bajos (_).</small>
                    </div>
                    <div class="form-group">
                        <label for="palabra_secreta">Contraseña</label>
                        <input type="password" id="palabra_secreta" placeholder="Contraseña" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="palabra_secreta_confirm">Confirmar contraseña</label>
                        <input type="password" id="palabra_secreta_confirm" placeholder="Confirmar contraseña"
                            class="form-control">
                        <small class="text-muted">La contraseña debe tener entre 8 y 12 caracteres, entre ellos debe
                            haber al menos un dígito, una letra mayúscula y una letra minúscula.</small>
                    </div>
                    <div class="form-group">
                        <div class="checkbox" style="display: flex; align-items: center; margin: 0;">
                            <input type="checkbox" id="administrador" value="1" style="margin: 0 8px 0 0;">
                            <label for="administrador" style="margin: 0;">
                                ¿Administrador?
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <div class="row">
                        <div class="col-xs-12">
                            <div hidden="hidden" class="alert">
                                <span id="mostrar_resultados">Hola</span>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-xs-6">
                            <button id="guardar_usuario" class="form-control btn btn-success">Guardar</button>
                        </div>
                        <div class="col-xs-6">
                            <button data-dismiss="modal" class="form-control btn btn-danger">Cancelar</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Cambiar Contraseña -->
    <div id="modal_formulario_cambiar_pass" class="modal fade" role="dialog">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Cambiar contraseña</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="new_password">Nueva contraseña</label>
                        <input type="password" id="new_password" placeholder="Nueva contraseña" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="confirm_new_password">Repite la nueva contraseña</label>
                        <input type="password" id="confirm_new_password" placeholder="Confirmar contraseña"
                            class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <div class="row">
                        <div class="col-xs-6">
                            <button id="cambiar_pass" class="form-control btn btn-warning">Cambiar</button>
                        </div>
                        <div class="col-xs-6">
                            <button data-dismiss="modal" class="form-control btn btn-default">Cancelar</button>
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
    <script src="./js/usuarios.js"></script>