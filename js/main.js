$(document).ready(function () {
    PNotify.prototype.options.styling = "fontawesome";
    $.fn.extend({
        animateCss: function (animationName) {
            var animationEnd = 'webkitAnimationEnd mozAnimationEnd MSAnimationEnd oanimationend animationend';
            this.addClass('animated ' + animationName).one(animationEnd, function () {
                $(this).removeClass('animated ' + animationName);
            });
            return this; // Permitir encadenamiento: .animateCss(...).parent() etc.
        }
    });
});

String.prototype.decodificar = function () {
    return JSON.parse(this);
};
String.prototype.termina_con = function (busqueda) {
    return busqueda === this.substring(this.length - busqueda.length, this.length);
};

// Variable global para controlar el tiempo entre notificaciones
var intervaloNotificacionStock = 5 * 60 * 1000; // 5 minutos en milisegundos

function comprobar_productos_con_existencia_minima() {
    // Verificar si el usuario desactivó las notificaciones en esta sesión
    if (sessionStorage.getItem('notificacionesStockDesactivadas') === 'true') {
        return;
    }

    // Verificar si estamos en páginas donde no debe aparecer la notificación
    if (window.location.href.termina_con("productos-en-stock") ||
        window.location.href.termina_con("inventarios")) {
        return;
    }

    // Crear una clave única para esta sesión/pestaña
    var sessionKey = 'ultimaNotificacionStock_' + window.location.pathname;
    var ultimaNotificacion = localStorage.getItem(sessionKey);
    var tiempoActual = new Date().getTime();

    // Si no hay registro previo o ha pasado el tiempo suficiente
    if (!ultimaNotificacion || (tiempoActual - parseInt(ultimaNotificacion) >= intervaloNotificacionStock)) {

        $.post("./modulos/inventario/comprobar_productos_con_existencia_minima.php", function (datos) {
            var numero_productos = parseInt(datos.decodificar());
            if (numero_productos > 0) {
                // Guardar el tiempo actual en localStorage con clave única
                localStorage.setItem(sessionKey, tiempoActual.toString());

                // Crear la notificación con el texto original - SIN delay automático
                var notificacion = new PNotify({
                    title: "⚠️ Stock Bajo",
                    text: "<div style='margin-bottom: 10px;'>Hay <strong>" + numero_productos + " producto(s)</strong> con stock bajo.</div>" +
                          "<div style='margin-bottom: 8px;'><a href='./productos-en-stock' style='color: #fff; font-weight: bold;'>Ver productos afectados</a></div>" +
                          "<div style='border-top: 1px solid rgba(255,255,255,0.2); padding-top: 8px;'>" +
                          "<button id='btn-no-mostrar' style='background: transparent; border: none; color: #fff; cursor: pointer; text-decoration: underline; font-size: 12px;'>No volver a mostrar este mensaje</button>" +
                          "</div>",
                    type: "warning",
                    hide: false, // No ocultar automáticamente
                    buttons: {
                        closer: true,
                        sticker: false
                    }
                });

                // Agregar el evento click al botón después de que se renderice la notificación
                setTimeout(function() {
                    $('#btn-no-mostrar').click(function (e) {
                        e.preventDefault();
                        e.stopPropagation();

                        // Desactivar notificaciones para esta sesión
                        sessionStorage.setItem('notificacionesStockDesactivadas', 'true');

                        // Cerrar la notificación actual
                        notificacion.remove();
                        
                        // Opcional: Mostrar confirmación breve
                        new PNotify({
                            title: "Preferencia guardada",
                            text: "No se mostrarán más alertas de stock en esta sesión.",
                            type: "success",
                            delay: 2000
                        });
                    });
                }, 100);
            }
        });
    }
}

function validar_formulario(padre_formulario) {
    var focus_fue_dado = false,
        todos_los_campos_llenos = true;
    $(padre_formulario + " input").each(function () {
        if ($(this).data("requerido")) {
            if ($(this).val().length <= 0) {
                todos_los_campos_llenos = false;
                $(this).parent().addClass("has-error");
                $(this).animateCss("shake");
                if (!focus_fue_dado) {
                    $(this).focus();
                    focus_fue_dado = true;
                }
            }
        }
    });
    return todos_los_campos_llenos;
}