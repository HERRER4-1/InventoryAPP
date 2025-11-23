<body class="login-page" style="background: linear-gradient(135deg, #065183cd 0%, #022c48ff 100%); min-height: 100vh; display: flex; align-items: center;">
    <div class="login-box">
        <div class="login-logo" style="margin-bottom: 30px;">
            <h2 style="color: white; font-weight: 600; margin: 0; text-shadow: 0 2px 4px rgba(0,0,0,0.3);"><?php echo NOMBRE_NEGOCIO ?></h2>
            <p style="color: #e2e8f0; margin: 5px 0 0 0; font-size: 14px;">Sistema de Gestión de Inventario y Ventas</p>
        </div><!-- /.login-logo -->
        
        <div class="login-box-body" style="background: white; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.2); padding: 30px; border: none;">
            <p class="login-box-msg" style="font-size: 18px; font-weight: 600; color: #2d3748; margin-bottom: 25px; border-bottom: 2px solid #4a5568; padding-bottom: 10px;">Iniciar Sesión</p>
            
            <div class="form-group has-feedback" style="margin-bottom: 20px;">
                <label for="usuario" style="font-weight: 600; color: #4a5568; margin-bottom: 8px;">Usuario</label>
                <div style="position: relative;">
                    <input
                        type="text"
                        class="form-control"
                        id="usuario"
                        placeholder=" Ingresa tu usuario"
                        autofocus
                        style="border-radius: 8px; border: 2px solid #e2e8f0; padding: 12px 15px 12px 40px; height: 48px; font-size: 15px; transition: all 0.3s;"
                    />
                    <span class="glyphicon glyphicon-user form-control-feedback" style="left: 15px; color: #4a5568; line-height: 48px; font-size: 16px;"></span>
                </div>
            </div>
            
            <div class="form-group has-feedback" style="margin-bottom: 25px;">
                <label for="palabra_secreta" style="font-weight: 600; color: #4a5568; margin-bottom: 8px;">Contraseña</label>
                <div style="position: relative;">
                    <input
                        type="password"
                        class="form-control"
                        id="palabra_secreta"
                        placeholder=" Escribe tu contraseña"
                        style="border-radius: 8px; border: 2px solid #e2e8f0; padding: 12px 15px 12px 40px; height: 48px; font-size: 15px; transition: all 0.3s;"
                    />
                    <span class="glyphicon glyphicon-lock form-control-feedback" style="left: 15px; color: #4a5568; line-height: 48px; font-size: 16px;"></span>
                </div>
            </div>
            
            <div class="row">
                <div class="col-sm-12">
                    <button id="iniciar_sesion" class="btn btn-primary btn-flat btn-block" 
                            style="background: linear-gradient(135deg,  #2d3748 0%, #4a5568 100%); border: none; border-radius: 8px; padding: 14px; font-weight: 600; font-size: 16px; height: 50px; transition: all 0.3s; box-shadow: 0 4px 15px rgba(74, 85, 104, 0.3);">
                        Iniciar Sesión
                    </button>
                </div><!-- /.col -->
            </div>
        </div><!-- /.login-box-body -->
    </div><!-- /.login-box -->

    <style>
        .form-control:focus {
            border-color: #4a5568 !important;
            box-shadow: 0 0 0 0.2rem rgba(74, 85, 104, 0.15) !important;
        }
        
        #iniciar_sesion:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(74, 85, 104, 0.4) !important;
        }
        
        .login-box {
            width: 400px;
            margin: 0 auto;
        }
        
        @media (max-width: 480px) {
            .login-box {
                width: 90%;
                margin: 20px auto;
            }
        }
    </style>

    <script>
        $(document).ready(function () {
            $("#usuario").focus();
            escuchar_elementos();
        });

        function escuchar_elementos() {
            $("#usuario").keyup(function (evento) {
                if (evento.keyCode === 13) $("#palabra_secreta").focus();
            });

            $("#palabra_secreta").keyup(function (evento) {
                if (evento.keyCode === 13) $("#iniciar_sesion").click();
            });

            $("#iniciar_sesion").click(function () {
                var usuario = $("#usuario").val(),
                    palabra_secreta = $("#palabra_secreta").val();
                if (usuario.length <= 0 || palabra_secreta.length <= 0) {
                    $("#usuario").focus();
                    return;
                }
                var html_original = $("#iniciar_sesion").html();
                $("#iniciar_sesion")
                    .html('Comprobando... <i class="fa fa-spin fa-refresh"></i>')
                    .removeClass('btn-success btn-warning btn-danger')
                    .addClass('btn-warning')
                    .css('background', 'linear-gradient(135deg, #d69e2e 0%, #b7791f 100%)');
                    
                $.post('./modulos/usuarios/comprobar_datos.php', {datos_usuario: [usuario, palabra_secreta]}, function (respuesta) {

                    respuesta = JSON.parse(respuesta);
                    console.log("La respuesta es:", respuesta);
                    if (respuesta === true) {
                        $("#iniciar_sesion")
                            .html('Correcto <i class="fa fa-check-square"></i>')
                            .removeClass('btn-success btn-warning btn-danger')
                            .addClass('btn-success')
                            .css('background', 'linear-gradient(135deg, #38a169 0%, #2f855a 100%)')
                            .animateCss("bounceOut");
                        setTimeout(function () {
                            window.location.reload();
                        }, 200);
                    } else {
                        $("#iniciar_sesion")
                            .html('Datos incorrectos <i class="fa fa-exclamation"></i>')
                            .removeClass('btn-success btn-warning btn-danger')
                            .addClass('btn-danger')
                            .css('background', 'linear-gradient(135deg, #e53e3e 0%, #c53030 100%)')
                            .animateCss("shake");
                        $("#usuario").focus();
                    }
                });
            });
        }
    </script>
    <!-- jQuery 2.1.3 -->
    <script src="./public/plugins/jQuery/jQuery-2.1.3.min.js"></script>
    <!-- Bootstrap 3.3.2 JS -->
    <script src="./public/bootstrap/js/bootstrap.min.js" type="text/javascript"></script>
    <!-- iCheck -->
    <script src="./public/plugins/iCheck/icheck.min.js" type="text/javascript"></script>
    <script>
        $(function () {
        $('input').iCheck({
            checkboxClass: 'icheckbox_square-blue',
            radioClass: 'iradio_square-blue',
            increaseArea: '20%' // optional
        });
        });
    </script>
</body>