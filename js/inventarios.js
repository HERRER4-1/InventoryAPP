var $mostrar_resultados = $("#modal_mostrar_resultados"),
    $contenedor_productos = $("#cuerpo_tabla_productos"),
    OFFSET = 0,
    LIMITE = 7,
    id_temporal_ayudante = undefined,
    esta_editando = undefined,
    tooltip_esta_mostrado = undefined,
    ayudante_cantidad = undefined,
    numero_total_productos = undefined,
    esta_buscando = undefined,
    busqueda_anterior = undefined,
    pCompra = 0,
    pUtilidad = 0,
    pPorcentaje = 0,
    npCompra = 0,
    pVenta = 0;

var delay = (function () {
    var timer = 0;
    return function (callback, ms) {
        clearTimeout(timer);
        timer = setTimeout(callback, ms);
    };
})();

$(document).ready(function () {
    principal();
});

function esperar_para_buscar() {
    puede_buscar = true;
    buscar_producto($("#buscar_producto").val())
}

function principal() {
    escuchar_elementos();
    consultar_todos_los_productos();
    $("li#elem_inventarios").addClass("active");
}

function deshabilitar_para_transaccion() {
    $("input, button").prop("disabled", true);
    if (esta_buscando === true) {
        $("#buscar_producto").prop("disabled", false);
    }
}

function habilitar_para_transaccion() {
    $("input, button").prop("disabled", false);
}

function dar_baja(numero_piezas, razon_baja) {
    deshabilitar_para_transaccion();
    $.post('./modulos/inventario/dar_baja_inventario.php',
        {
            rowid: id_temporal_ayudante,
            numero_piezas: numero_piezas,
            razon_baja: razon_baja
        },
        function (respuesta) {
            respuesta = JSON.parse(respuesta);
            if (respuesta === true) {
                $("#mostrar_resultados_dar_baja")
                    .html("<i class = 'fa fa-check'></i> ¡Correcto!")
                    .parent()
                    .removeClass('alert-success alert-warning alert-danger')
                    .addClass('alert-success')
                    .show("slow")
                    .delay(1000)
                    .hide("slow", function () {
                        $("#modal_dar_baja").modal("hide");
                    });
                consultar_todos_los_productos();
            } else {
                $("#mostrar_resultados_dar_baja")
                    .html("<strong>Error: </strong>" + respuesta.toString())
                    .parent()
                    .removeClass('alert-success alert-warning alert-danger')
                    .addClass('alert-danger')
                    .show("slow")
                    .delay(2000)
                    .hide("slow", function () {
                        $("#modal_dar_baja").modal("hide");
                    });
            }
            habilitar_para_transaccion();
        });
}

function agregar_piezas(numero_piezas, id_producto) {
    deshabilitar_para_transaccion();
    $.post('./modulos/inventario/agregar_piezas_producto.php', {
        "numero_piezas": numero_piezas,
        "id_producto": id_producto
    }, function (respuesta) {
        respuesta = JSON.parse(respuesta);
        if (respuesta === true) {
            $("#mostrar_resultados_agregar_piezas")
                .html("<i class='fa-check fa'></i> ¡Piezas agregadas correctamente!")
                .parent()
                .removeClass('alert-success alert-warning')
                .addClass('alert-success')
                .delay(300)
                .hide("slow", function () {
                    $("#modal_agregar_piezas").modal("hide");
                    $("#numero_piezas_agregar").val("");
                    $("#agregar_piezas").prop("disabled", false);
                });
            consultar_todos_los_productos();
        }
        habilitar_para_transaccion();
    });
}

function consultar_producto(codigo_producto) {
    $.post('./modulos/inventario/consultar_producto.php', { codigo_producto: codigo_producto }, function (respuesta) {
        respuesta = JSON.parse(respuesta);
        ayudante_cantidad = respuesta.cantidad;
        llenar_formulario_para_editar(respuesta);
    });
}

function consultar_cantidad_producto() {
    $.post('./modulos/inventario/consultar_cantidad_producto.php', { rowid: id_temporal_ayudante }, function (cantidad) {
        cantidad = JSON.parse(cantidad);
        console.log('cantidad ', cantidad);
        ayudante_cantidad = cantidad;
    });
}

function consultar_numero_total_productos() {
    $.post('./modulos/inventario/consultar_numero_total_productos.php', function (respuesta) {
        respuesta = JSON.parse(respuesta);
        numero_total_productos = respuesta;
    });
}

function llenar_formulario_para_editar(datos_producto) {
    $("#modal_titulo").text("Editar producto");
    $("#modal_label_inventario").text("Cantidad");
    $("#modal_id_producto").val(datos_producto.codigo);
    $("#modal_nombre_producto").val(datos_producto.nombre);
    $("#modal_precio_compra").val(datos_producto.precio_compra);
    $("#modal_precio_venta").val(datos_producto.precio_venta);
    $("#modal_inventario").attr("placeholder", "Cantidad").val(datos_producto.existencia);
    $("#modal_stock").val(datos_producto.stock);
    $("#modal_familia").val(datos_producto.familia);
}

function buscar_producto(busqueda) {
    OFFSET = 0;
    esta_buscando = true;

    $.post('./modulos/inventario/buscar_producto.php', {
        busqueda: busqueda,
        limite: LIMITE,
        offset: OFFSET
    }, function (respuesta) {
        respuesta = JSON.parse(respuesta);
        consultar_numero_total_productos_busqueda();
        dibujar_todos_los_productos(respuesta);
    });
}

function escuchar_elementos() {
    // Agregar producto - ABRE MODAL
    $("#agregar_producto").click(function (evento) {
        evento.preventDefault();
        evento.stopPropagation();

        // Limpiar y preparar formulario para AGREGAR
        limpiar_formulario_modal();
        esta_editando = false;
        $("#modal_titulo").text("Registrar nuevo producto");
        $("#modal_label_inventario").text("Inventario inicial");
        $("#modal_inventario").attr("placeholder", "Inventario inicial");

        // Mostrar modal
        $("#modal_agregar_producto").modal("show");

        // Enfocar el primer campo
        setTimeout(function () {
            $("#modal_id_producto").focus();
        }, 500);

        return false;
    });

    // Editar producto - ABRE MODAL
    $(document).on("click", ".editar", function (evento) {
        evento.preventDefault();
        esta_editando = true;
        id_temporal_ayudante = $(this).data("id");
        consultar_producto($(this).data("id"));

        // Mostrar modal para editar
        $("#modal_agregar_producto").modal("show");
    });

    // EVENTO NUEVO: Guardar producto en el modal
    $("#modal_guardar_producto").click(function (evento) {
        insertar_producto_modal();
    });

    // EVENTOS NUEVOS: Para el modal
    $("#modal_agregar_producto").on("hidden.bs.modal", function () {
        limpiar_formulario_modal();
        esta_editando = false;
    });

    $("#modal_agregar_producto").on("shown.bs.modal", function () {
        $("#modal_id_producto").focus();
    });

    // Funcionalidad del formulario modal
    $("#modal_porcentaje_utilidad").keyup(function () {
        pCompra = $("#modal_precio_compra").val();
        npCompra = parseFloat(pCompra);
        pUtilidad = $("#modal_porcentaje_utilidad").val();

        pUtilidad /= 100;
        pPorcentaje = npCompra * pUtilidad;

        pVenta = pPorcentaje + npCompra;

        $("#modal_precio_venta").val((pVenta).toFixed(2));
    });

    $("#modal_chkPorcentaje").change(function () {
        if ($("#modal_chkPorcentaje").is(':checked')) {
            $("#modal_precio_venta").prop('disabled', true);
            $("#modal_precio_venta").parent().addClass("col-sm-6").removeClass("col-sm-12");
            $("#modal_porcentaje_utilidad").parent().addClass("col-sm-6").show();
        } else {
            $("#modal_precio_venta").prop('disabled', false).val("");
            $("#modal_precio_venta").parent().removeClass("col-sm-6").addClass("col-sm-12");
            $("#modal_porcentaje_utilidad").parent().removeClass("col-sm-6").hide();
            $("#modal_porcentaje_utilidad").val("");
        }
    });

    $("#modal_precio_venta, #modal_precio_compra").keyup(function (evento) {
        var precio_compra = $("#modal_precio_compra").val();
        var precio_venta = $("#modal_precio_venta").val();
        var utilidad = precio_venta - precio_compra;
        if (precio_compra > 0 && precio_venta > 0 && utilidad > 0) {
            $("#modal_mostrar_utilidad")
                .show()
                .text((utilidad).toFixed(2))
                .parent()
                .show();
        }
        else {
            $("#modal_mostrar_utilidad")
                .hide()
                .text("")
                .parent()
                .hide();
        }
    });

    // Resto de eventos existentes (sin cambios)
    $("input#buscar_producto, input#modal_nombre_producto").keyup(function (evento) {
        if (evento.keyCode >= 64 && evento.keyCode <= 90) this.value = this.value.toUpperCase();
    });

    $("#modal_precio_venta").keyup(function (evento) {
        if (evento.keyCode === 13) $("#modal_inventario").focus();
    });

    $("#modal_inventario").keyup(function (evento) {
        if (evento.keyCode === 13) {
            $("#modal_guardar_producto").click();
        }
    });

    // BUSCADOR SIMPLIFICADO - Sin complicaciones
    $("#buscar_producto").on('input', function (event) {
        var busquedaActual = $(this).val().trim();

        // Solo buscar si el texto cambió
        if (busquedaActual === busqueda_anterior) {
            return;
        }

        // Clear cualquier timer anterior
        clearTimeout(window.busquedaTimer);

        // Timer para buscar después de que el usuario deje de escribir
        window.busquedaTimer = setTimeout(function () {
            if (busquedaActual.length > 0) {
                esta_buscando = true;
                buscar_producto(busquedaActual);
            } else {
                esta_buscando = false;
                consultar_todos_los_productos();
            }
            busqueda_anterior = busquedaActual;
        }, 300);
    });

    // También puedes agregar la tecla Enter para buscar inmediatamente
    $("#buscar_producto").on('keypress', function (event) {
        if (event.keyCode === 13) { // Enter
            event.preventDefault();
            var busquedaActual = $(this).val().trim();
            if (busquedaActual.length > 0) {
                esta_buscando = true;
                buscar_producto(busquedaActual);
            } else {
                esta_buscando = false;
                consultar_todos_los_productos();
            }
            busqueda_anterior = busquedaActual;
        }
    });


    $(document).on("click", "#cargar_productos_nuevos", function (evento) {
        if (OFFSET - LIMITE > 0) {
            OFFSET = OFFSET - LIMITE;
        } else {
            OFFSET = 0;
        }
        if (esta_buscando === true) {
            buscar_producto($("#buscar_producto").val());
        } else {
            consultar_todos_los_productos();
        }
    });

    $(document).on("click", "#cargar_productos_antiguos", function (evento) {
        if (OFFSET + LIMITE < numero_total_productos) {
            OFFSET = OFFSET + LIMITE;
        }
        if (esta_buscando === true) {
            buscar_producto($("#buscar_producto").val());
        } else {
            consultar_todos_los_productos();
        }
    });

    $(document).on("click", ".eliminar, .editar, .agregar-piezas, .dar-baja", function () {
        $("button[data-toggle='tooltip']").tooltip("hide");
        tooltip_esta_mostrado = false;
    });

    $(document).on("click", ".dar-baja", function () {
        id_temporal_ayudante = $(this).data("id");
        $("#modal_dar_baja").modal("show");
        consultar_cantidad_producto();
    });

    $(document).on("click", "button[data-toggle='tooltip']", function () {
        if (tooltip_esta_mostrado) {
            $(this).tooltip("hide");
            tooltip_esta_mostrado = false;
        } else {
            $(this).tooltip("show");
            tooltip_esta_mostrado = true;
        }
    });

    $("#modal_agregar_piezas").on("hidden.bs.modal", function () {
        $("#numero_piezas_agregar").val("").parent().removeClass('has-error');
    });

    $("#modal_dar_baja").on("shown.bs.modal", function () {
        $("#numero_piezas_baja").focus();
    });

    $("#modal_dar_baja").on("hidden.bs.modal", function () {
        $("#numero_piezas_baja, #motivo_baja").val("");
        $("#mostrar_resultados_dar_baja").parent().hide();
        $("#numero_piezas_baja").parent().removeClass('has-error');
    });

    $("#modal_agregar_piezas").on("shown.bs.modal", function () {
        $("#numero_piezas_agregar").focus();
    });

    $(document).on("click", ".eliminar", function (evento) {
        id_temporal_ayudante = $(this).data("id");
        $("#modal_confirmar").modal("show");
    });

    $(document).on("click", ".agregar-piezas", function (evento) {
        id_temporal_ayudante = $(this).data("id");
        $("#modal_agregar_piezas").modal("show");
    });

    $("#numero_piezas_agregar").keyup(function (evento) {
        if ($(this).val().length > 0) $(this).parent().removeClass('has-error');
    });

    $("#agregar_piezas").click(function (evento) {
        var numero_piezas = $("#numero_piezas_agregar").val();
        if (isNaN(numero_piezas) || numero_piezas.length <= 0 || numero_piezas <= 0) {
            $("#numero_piezas_agregar").focus().animateCss("shake");
            $("#numero_piezas_agregar").parent().addClass('has-error');
            return;
        }
        $("#mostrar_resultados_agregar_piezas")
            .html("<i class='fa fa-spinner fa-spin'></i> Agregando piezas...")
            .parent()
            .removeClass('alert-success alert-warning')
            .addClass('alert-warning')
            .show("slow");
        $(this).prop("disabled", true);
        agregar_piezas(numero_piezas, id_temporal_ayudante);
    });

    $("[data-requerido='true']").keyup(function (evento) {
        if (evento.keyCode === 13) {
            $(this).parent().next("div").children("input").focus();
        }
        if ($(this).val()) $(this).parent().removeClass('has-error');
        $mostrar_resultados.parent().hide();
    });

    $("#eliminar_producto").click(function () {
        $("#mostrar_resultados_eliminar")
            .html('<i class="fa fa-spin fa-spinner"></i> Eliminando...')
            .parent()
            .removeClass('alert-success alert-warning')
            .addClass('alert-warning')
            .show("slow");
        deshabilitar_para_eliminar();
        eliminar_producto(id_temporal_ayudante);
    });

    $("#numero_piezas_baja").keyup(function () {
        if (!isNaN($(this).val()) && $(this).val() > 0) {
            $(this).parent().removeClass('has-error');
        }
    });

    $("#dar_baja").click(function () {
        var numero_piezas = $("#numero_piezas_baja").val(),
            razon = $("#motivo_baja").val();
        var mensaje_error = undefined;
        if (numero_piezas === "")
            mensaje_error = "No puedes dejar el campo vacío.";
        if (numero_piezas <= 0)
            mensaje_error = "No puedes quitar menos de cero piezas.";
        if (ayudante_cantidad - numero_piezas < 0)
            mensaje_error = "No puedes quitar más piezas de las que tienes.";
        if (mensaje_error !== undefined) {
            $("#mostrar_resultados_dar_baja")
                .html("<strong>Error:</strong> " + mensaje_error)
                .parent()
                .removeClass('alert-success alert-warning alert-danger')
                .addClass('alert-warning')
                .show("slow", function () {
                    $("#numero_piezas_baja").focus().animateCss("shake");
                    $("#numero_piezas_baja").parent().addClass("has-error");

                });
            return;
        }

        if (razon.length <= 0) {
            $("#mostrar_resultados_dar_baja")
                .html("<strong>Error:</strong> No puedes dejar el campo vacío.")
                .parent()
                .removeClass('alert-success alert-warning alert-danger')
                .addClass('alert-warning')
                .show("slow", function () {
                    $("#motivo_baja").focus().animateCss("shake");
                    $("#motivo_baja").parent().addClass("has-error");

                });
            return;
        }

        $("#numero_piezas_baja, #motivo_baja").parent().removeClass('has-error');
        $("#mostrar_resultados_dar_baja")
            .html("<i class = 'fa fa-spin fa-spinner'></i> Dando de baja...")
            .parent()
            .show()
            .removeClass('alert-success alert-warning alert-danger')
            .addClass('alert-warning');
        dar_baja(numero_piezas, razon);
    });

}

function isInt(n) {
    return n % 1 === 0;
}

function eliminar_producto(id_producto) {
    deshabilitar_para_transaccion();

    console.log("Eliminando producto ID:", id_producto); // Para debug

    $.post('./modulos/inventario/eliminar_producto.php', {
        rowid: id_producto
    }, function (respuesta) {
        console.log("Respuesta del servidor:", respuesta); // Para debug

        try {
            respuesta = JSON.parse(respuesta);

            if (respuesta === true) {
                $("#mostrar_resultados_eliminar")
                    .html("<i class='fa fa-check'></i> ¡Producto eliminado correctamente!")
                    .parent()
                    .removeClass("alert-warning alert-danger")
                    .addClass('alert-success')
                    .show("slow")
                    .delay(1000)
                    .hide("slow", function () {
                        $("#modal_confirmar").modal("hide");
                        habilitar_para_eliminar();
                    });
                consultar_todos_los_productos();
            } else {
                $("#mostrar_resultados_eliminar")
                    .html("<strong>Error: </strong>" + (respuesta.toString() || "Error desconocido"))
                    .parent()
                    .removeClass("alert-warning alert-success")
                    .addClass('alert-danger')
                    .show("slow")
                    .delay(3000)
                    .hide("slow", function () {
                        $("#modal_confirmar").modal("hide");
                        habilitar_para_eliminar();
                    });
            }
        } catch (e) {
            console.error("Error parseando respuesta:", e);
            $("#mostrar_resultados_eliminar")
                .html("<strong>Error: </strong>Respuesta inválida del servidor")
                .parent()
                .removeClass("alert-warning alert-success")
                .addClass('alert-danger')
                .show("slow")
                .delay(3000)
                .hide("slow", function () {
                    $("#modal_confirmar").modal("hide");
                    habilitar_para_eliminar();
                });
        }

        habilitar_para_transaccion();
    }).fail(function (xhr, status, error) {
        console.error("Error AJAX:", status, error);
        $("#mostrar_resultados_eliminar")
            .html("<strong>Error de conexión: </strong>" + error)
            .parent()
            .removeClass("alert-warning alert-success")
            .addClass('alert-danger')
            .show("slow")
            .delay(3000)
            .hide("slow", function () {
                $("#modal_confirmar").modal("hide");
                habilitar_para_eliminar();
            });
        habilitar_para_transaccion();
    });
}

function deshabilitar_para_eliminar() {
    $("#cancelar_confirmacion_eliminar, #eliminar_producto").prop("disabled", true);
}

function habilitar_para_eliminar() {
    $("#cancelar_confirmacion_eliminar, #eliminar_producto").prop("disabled", false);
}

function dibujar_todos_los_productos(productos) {
    $contenedor_productos.empty();

    if (productos.length <= 0) {
        $("#cargar_productos_nuevos, #cargar_productos_antiguos").hide();
        var html_contenedor = "<tr><td colspan='9'>"
            + "<h2 class='text-center'>"
            + "<i class='fa fa-4x fa-archive'></i><br>"
            + "Todavía no hay productos <br>"
            + "<small>Agrega unos con el formulario de la izquierda</small></h2>"
            + "</td></tr>";

        if (esta_buscando === true) {
            html_contenedor = "<tr><td colspan='9'>"
                + "<h2 class='text-center'>"
                + "<i class='fa fa-4x fa-frown-o'></i><br>"
                + "Ningún producto coincide con tu búsqueda <br>"
                + "<small>Comprueba tu ortografía e inténtalo de nuevo</small></h2>"
                + "</td></tr>";
        }
        $contenedor_productos
            .append(html_contenedor)
            .parent()
            .find("thead")
            .hide();
        if (esta_buscando !== true) {
            $("#buscar_producto").prop("disabled", true);
        }
        return;
    }

    $("#cargar_productos_nuevos, #cargar_productos_antiguos").show();
    $contenedor_productos
        .parent()
        .find("thead")
        .show();

    $("#buscar_producto").prop("disabled", false);
    var nombre, codigo;
    for (var i = 0; i < productos.length; i++) {
        nombre = productos[i].nombre;
        codigo = productos[i].codigo;
        if (esta_buscando === true) {
            nombre = nombre.replace($("#buscar_producto").val(), "<kbd>" + $("#buscar_producto").val() + "</kbd>");
            codigo = codigo.replace($("#buscar_producto").val(), "<kbd>" + $("#buscar_producto").val() + "</kbd>");
        }
        $contenedor_productos
            .append(
                $('<tr>')
                    .append(
                        $('<td class="text-center">').html(codigo),
                        $('<td style="word-wrap: break-word; white-space: normal;">').html(nombre),
                        $('<td class="text-center">').html(simboloMoneda + " " + productos[i].precio_compra),
                        $('<td class="text-center">').html(simboloMoneda + " " + productos[i].precio_venta),
                        $('<td class="text-center">').html(simboloMoneda + " " + productos[i].utilidad),
                        $('<td class="text-center">').html(productos[i].existencia),
                        $('<td class="text-center">').html(productos[i].stock),
                        $('<td class="text-center">').html(productos[i].familia),
                        $('<td class="text-center">')
                            .append(
                                $("<div class='btn-actions'>")
                                    .append(
                                        $("<button data-id = '" + productos[i].rowid + "'>")
                                            .addClass('eliminar btn-ms btn-danger btn-action btn-low')
                                            .attr('title', 'Eliminar producto')
                                            .html($("<i>").addClass('fa fa-trash'))
                                    )
                                    .append(
                                        $("<button data-id = '" + productos[i].rowid + "'>")
                                            .addClass('editar btn-ms btn-warning btn-action btn-edit')
                                            .attr('title', 'Editar producto')
                                            .html($("<i>").addClass('fa fa-pencil'))
                                    )
                                    .append(
                                        $("<button data-id = '" + productos[i].rowid + "'>")
                                            .addClass('agregar-piezas btn-ms btn-success btn-action btn-add')
                                            .attr('title', 'Agregar piezas')
                                            .html($("<i>").addClass('fa fa-plus-circle'))
                                    )
                                    .append(
                                        $("<button data-id = '" + productos[i].rowid + "'>")
                                            .addClass('dar-baja btn-ms btn-info btn-action btn-remove')
                                            .attr('title', 'Dar de baja')
                                            .html($("<i>").addClass('fa fa-minus-circle'))
                                    )
                            )
                    )
            );
    }
}

// Insertar producto desde el modal
function insertar_producto_modal() {
    if (validar_formulario_modal()) {
        var id_producto = $("#modal_id_producto").val(),
            nombre_producto = $("#modal_nombre_producto").val(),
            precio_compra = $("#modal_precio_compra").val(),
            precio_venta = $("#modal_precio_venta").val(),
            inventario_inicial = $("#modal_inventario").val(),
            stock = $("#modal_stock").val(),
            familia = $("#modal_familia").val(),
            datos_producto = [],
            utilidad = precio_venta - precio_compra;

        if (utilidad < 0) {
            $("#modal_precio_venta").focus().tooltip("show");
            return;
        }

        datos_producto.push(
            id_producto,
            nombre_producto,
            precio_compra,
            precio_venta,
            utilidad,
            inventario_inicial,
            stock,
            familia
        );

        var ruta = "./modulos/inventario/insertar_producto.php",
            texto_resultado = "<i class='fa fa-spinner fa-spin'></i> Registrando producto...";

        if (esta_editando) {
            if (isNaN($("#modal_inventario").val()) || $("#modal_inventario").val() < ayudante_cantidad) {
                $("#modal_inventario").animateCss('shake');
                $("#modal_inventario").parent().addClass('has-error');
                return;
            }
            ruta = "./modulos/inventario/editar_producto.php";
            texto_resultado = "<i class='fa fa-spinner fa-spin'></i> Guardando producto...";
            datos_producto.push(id_temporal_ayudante);
        }

        // Usar el selector correcto para el modal
        $("#modal_mostrar_resultados")
            .html(texto_resultado)
            .parent()
            .removeClass("alert-success alert-warning")
            .addClass('alert-warning')
            .show("slow");

        deshabilitar_para_transaccion();
        $.post(ruta, { datos_producto: datos_producto }, function (data, textStatus, xhr) {
            habilitar_para_transaccion();
            data = JSON.parse(data);
            switch (parseInt(data)) {
                case 0:
                    $("#modal_mostrar_resultados")
                        .html("<i class='fa fa-check'></i> ¡Producto guardado exitosamente!")
                        .parent()
                        .removeClass('alert-success alert-warning alert-danger')
                        .addClass('alert-success')
                        .show("slow")
                        .delay(1000)
                        .hide("slow", function () {
                            // CERRAR EL MODAL inmediatamente después del mensaje
                            $("#modal_agregar_producto").modal("hide");

                            // Limpiar el formulario
                            limpiar_formulario_modal();
                            $("#modal_mostrar_utilidad").hide().text("").parent().hide();

                            // Actualizar la tabla de productos
                            consultar_todos_los_productos();

                            // Mostrar alerta de éxito en la página principal
                            mostrarAlertaExito();
                        });
                    break;
                case 1:
                    $("#modal_mostrar_resultados")
                        .html("<i class='fa fa-exclamation-circle'></i> <strong>Error:</strong><br>Error en la base de datos.")
                        .parent()
                        .removeClass('alert-success alert-warning alert-danger')
                        .addClass('alert-danger')
                        .show("slow");
                    break;
                case 2:
                    $("#modal_mostrar_resultados")
                        .html("<i class='fa fa-exclamation-circle'></i> <strong>Error:</strong><br>El id del producto ya está registrado")
                        .parent()
                        .removeClass('alert-success alert-warning alert-danger')
                        .addClass('alert-danger')
                        .show("slow");
                    $("#modal_id_producto").focus().animateCss("shake").parent().addClass('has-error');
                    break;
                default:
                    $("#modal_mostrar_resultados")
                        .html("<i class='fa fa-exclamation-circle'></i> <strong>Error:</strong><br>Error desconocido")
                        .parent()
                        .removeClass('alert-success alert-warning alert-danger')
                        .addClass('alert-danger')
                        .show("slow");
                    break;
            }
            esta_editando = false;
        });
    }
}

// Mostrar alerta de éxito
function mostrarAlertaExito() {
    var alerta = $("#alertsuccess");
    alerta.removeClass("hidden").show();

    // Auto-ocultar después de 3 segundos
    setTimeout(function () {
        alerta.fadeOut(500, function () {
            alerta.addClass("hidden");
        });
    }, 3000);
}

// Validar formulario del modal
function validar_formulario_modal() {
    var focus_fue_dado = false,
        todos_los_campos_llenos = true;

    $("#modal_agregar_producto input").each(function () {
        if ($(this).data("requerido")) {
            if ($(this).val().length <= 0 || (($(this).attr("type") == "number") && (isNaN($(this).val())))) {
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

// Limpiar formulario del modal
function limpiar_formulario_modal() {
    $("#modal_agregar_producto input").val("").parent().removeClass('has-error');
    $("#modal_mostrar_resultados").parent().hide();
    $("#modal_mostrar_utilidad").hide().text("").parent().hide();
}

function consultar_numero_total_productos_busqueda() {
    $.post('./modulos/inventario/consultar_numero_total_productos_busqueda.php', { busqueda: $("#buscar_producto").val() }, function (respuesta) {
        respuesta = JSON.parse(respuesta);
        numero_total_productos = respuesta;
    });
}

function consultar_todos_los_productos() {
    $.post('./modulos/inventario/consultar_todos_los_productos.php', {
        limite: LIMITE,
        offset: OFFSET
    }, function (respuesta) {
        respuesta = JSON.parse(respuesta);
        dibujar_todos_los_productos(respuesta);
        consultar_numero_total_productos();
    });
}
