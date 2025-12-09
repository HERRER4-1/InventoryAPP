var $mostrar_resultados = $("#modal_mostrar_resultados"),
    $contenedor_productos = $("#cuerpo_tabla_productos"),
    OFFSET = 0,
    LIMITE = 10,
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

var unidadesMedida = {
    'unidad': { singular: 'Unidad', plural: 'Unidades' },
    'kg': { singular: 'Kilogramo', plural: 'Kilogramos' },
    'g': { singular: 'Gramo', plural: 'Gramos' },
    'lb': { singular: 'Libra', plural: 'Libras' },
    'oz': { singular: 'Onza', plural: 'Onzas' },
    'lt': { singular: 'Litro', plural: 'Litros' },
    'ml': { singular: 'Mililitro', plural: 'Mililitros' },
    'm': { singular: 'Metro', plural: 'Metros' },
    'cm': { singular: 'Centímetro', plural: 'Centímetros' },
    'mm': { singular: 'Milímetro', plural: 'Milímetros' },
    'm2': { singular: 'm²', plural: 'm²' },
    'm3': { singular: 'm³', plural: 'm³' },
    'paq': { singular: 'Paquete', plural: 'Paquetes' },
    'caja': { singular: 'Caja', plural: 'Cajas' },
    'par': { singular: 'Par', plural: 'Pares' },
    'docena': { singular: 'Docena', plural: 'Docenas' },
    'cien': { singular: 'Ciento', plural: 'Cientos' }
};

// Función para formatear cantidad con unidad en singular/plural
function formatearCantidadConUnidad(cantidad, unidadCodigo) {
    var cantidadNum = parseInt(cantidad) || 0;
    var unidadInfo = unidadesMedida[unidadCodigo] || { singular: unidadCodigo, plural: unidadCodigo };

    // Determinar si es singular o plural
    var esSingular = cantidadNum === 1;
    var textoUnidad = esSingular ? unidadInfo.singular : unidadInfo.plural;

    // Formatear número (sin decimales si es entero)
    var cantidadTexto = cantidadNum.toString();

    return cantidadTexto + ' ' + textoUnidad;
}

// Función para formatear solo la unidad (sin cantidad)
function formatearUnidad(unidadCodigo) {
    var unidadInfo = unidadesMedida[unidadCodigo];
    if (!unidadInfo) return unidadCodigo;
    return unidadInfo.singular; // Mostrar siempre en singular para la columna de unidad
}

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

function consultar_producto(id_producto) {
    // El endpoint ahora acepta 'rowid' o 'codigo_producto'. Usamos rowid para evitar ambigüedades.
    $.post('./modulos/inventario/consultar_producto.php', { rowid: id_producto }, function (respuesta) {
        respuesta = JSON.parse(respuesta);
        // Asegurar que ayudante_cantidad sea entero (sin decimales)
        ayudante_cantidad = parseInt(respuesta.existencia) || 0;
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
    var callback = (arguments.length > 0 && typeof arguments[0] === 'function') ? arguments[0] : null;
    $.post('./modulos/inventario/consultar_numero_total_productos.php', function (respuesta) {
        respuesta = JSON.parse(respuesta);
        numero_total_productos = respuesta;

        // SIEMPRE renderizar paginación si hay productos
        renderPagination(numero_total_productos);

        if (callback) callback();
    });
}

function llenar_formulario_para_editar(datos_producto) {
    console.log("Datos del producto para editar:", datos_producto);

    $("#modal_titulo").text("Editar producto");
    $("#modal_label_inventario").text("Cantidad actual");

    // Llenar campos básicos
    $("#modal_id_producto").val(datos_producto.codigo);
    $("#modal_nombre_producto").val(datos_producto.nombre);
    $("#modal_precio_compra").val(parseFloat(datos_producto.precio_compra).toFixed(2));
    $("#modal_precio_venta").val(parseFloat(datos_producto.precio_venta).toFixed(2));
    // Mostrar existencia como entero (sin decimales)
    $("#modal_inventario").attr("placeholder", "Cantidad actual").val(parseInt(datos_producto.existencia) || 0);
    $("#modal_unidad").val(datos_producto.unidad || 'unidad');
    // Mostrar stock mínimo como entero
    $("#modal_stock").val(parseInt(datos_producto.stock) || 0);

    // IMPORTANTE: unidad_stock (nuevo campo)
    $("#modal_unidad_stock").val(datos_producto.unidad_stock || datos_producto.unidad || 'unidad');

    $("#modal_familia").val(datos_producto.familia || '');

    // Calcular y mostrar utilidad
    var precio_compra = parseFloat(datos_producto.precio_compra) || 0;
    var precio_venta = parseFloat(datos_producto.precio_venta) || 0;
    var utilidad = precio_venta - precio_compra;

    if (utilidad > 0) {
        $("#modal_mostrar_utilidad")
            .show()
            .text(utilidad.toFixed(2))
            .parent()
            .show();
    }

    // Guardar la cantidad actual para validaciones (entero)
    ayudante_cantidad = parseInt(datos_producto.existencia) || 0;

    console.log("Formulario listo para editar. Cantidad actual:", ayudante_cantidad);
}

function buscar_producto(busqueda, mantenerOffset = false) {
    // Si mantenemos offset es porque venimos de paginación; en otro caso reiniciamos al inicio
    if (!mantenerOffset) OFFSET = 0;
    esta_buscando = true;

    $.post('./modulos/inventario/buscar_producto.php', {
        busqueda: busqueda,
        limite: LIMITE,
        offset: OFFSET
    }, function (respuesta) {
        respuesta = JSON.parse(respuesta);
        dibujar_todos_los_productos(respuesta);
        // Pedimos total y renderizamos la paginación
        consultar_numero_total_productos_busqueda(function () {
            renderPagination(numero_total_productos);
        });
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

    // Guardar producto en el modal
    $("#modal_guardar_producto").click(function (evento) {
        insertar_producto_modal();
    });

    // Para el modal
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
                OFFSET = 0; // reset to first page when switching back to full list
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
                OFFSET = 0; // reset to first page when switching back to full list
                consultar_todos_los_productos();
            }
            busqueda_anterior = busquedaActual;
        }
    });


    // Legacy previous/next buttons removed; pagination handled by #pagination_inventory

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

    $("#modal_agregar_piezas").on("shown.bs.modal", function () {
        var unidadProducto = formatearUnidad(productoActual.unidad).toLowerCase();
        $("#numero_piezas_agregar").attr("placeholder", "Ingresa la cantidad de " + unidadProducto + " a agregar");
        $("#numero_piezas_agregar").focus();
    });

    $("#modal_dar_baja").on("shown.bs.modal", function () {
        var unidadProducto = formatearUnidad(productoActual.unidad).toLowerCase();
        $("#numero_piezas_baja").attr("placeholder", "Ingresa la cantidad de " + unidadProducto + " a dar de baja");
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
        // Ocultar paginación cuando no hay productos
        $("#pagination_inventory").closest('nav').hide();

        var html_contenedor = "<tr><td colspan='11'>"
            + "<h2 class='text-center'>"
            + "<i class='fa fa-4x fa-archive'></i><br>"
            + "Todavía no hay productos <br>"
            + "<small>Agrega unos con el botón 'Agregar Producto'</small></h2>"
            + "</td></tr>";

        if (esta_buscando === true) {
            html_contenedor = "<tr><td colspan='11'>"
                + "<h2 class='text-center'>"
                + '<i class="fa fa-4x fa-frown-o"></i><br>'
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

    // Siempre mostrar la paginación si hay productos (aunque sea 1)
    $("#pagination_inventory").closest('nav').show();
    $contenedor_productos.parent().find("thead").show();
    $("#buscar_producto").prop("disabled", false);

    for (var i = 0; i < productos.length; i++) {
        var producto = productos[i];
        var nombre = producto.nombre;
        var codigo = producto.codigo;

        // Resaltar búsqueda si estamos buscando
        if (esta_buscando === true && $("#buscar_producto").val()) {
            var busqueda = $("#buscar_producto").val();
            nombre = nombre.replace(busqueda, "<kbd>" + busqueda + "</kbd>");
            codigo = codigo.replace(busqueda, "<kbd>" + busqueda + "</kbd>");
        }

        // Formatear existencia con unidad (singular/plural)
        var existenciaTexto = formatearCantidadConUnidad(producto.existencia, producto.unidad);

        // Formatear stock mínimo con unidad (singular/plural)
        var unidadStock = producto.unidad_stock || producto.unidad;
        var stockTexto = formatearCantidadConUnidad(producto.stock, unidadStock);

        // Unidad para mostrar en columna separada (siempre singular)
        var unidadTexto = formatearUnidad(producto.unidad);

        $contenedor_productos
            .append(
                $('<tr>')
                    .append(
                        // Columna 1: Código
                        $('<td class="text-center">').html(codigo),

                        // Columna 2: Nombre
                        $('<td style="word-wrap: break-word; white-space: normal;">').html(nombre),

                        // Columna 3: Precio Compra
                        $('<td class="text-center">').html(simboloMoneda + " " + (parseFloat(producto.precio_compra) || 0).toFixed(2)),

                        // Columna 4: Precio Venta
                        $('<td class="text-center">').html(simboloMoneda + " " + (parseFloat(producto.precio_venta) || 0).toFixed(2)),

                        // Columna 5: Utilidad
                        $('<td class="text-center">').html(simboloMoneda + " " + (parseFloat(producto.utilidad) || 0).toFixed(2)),

                        // Columna 6: Existencia (cantidad + unidad)
                        $('<td class="text-center">').html(existenciaTexto),

                        // Columna 7: Stock Mínimo (cantidad + unidad)
                        $('<td class="text-center">').html(stockTexto),

                        // Columna 8: Unidad (solo el nombre de la unidad en singular)
                        $('<td class="text-center">').html(unidadTexto),

                        // Columna 9: Rubro (familia)
                        $('<td class="text-center">').html(producto.familia || ''),

                        // Columna 10: Opciones
                        $('<td class="text-center">')
                            .append(
                                $("<div class='btn-actions'>")
                                    .append(
                                        $("<button data-id = '" + producto.rowid + "'>")
                                            .addClass('eliminar btn-ms btn-danger btn-action btn-low')
                                            .attr('title', 'Eliminar producto')
                                            .html($("<i>").addClass('fa fa-trash'))
                                    )
                                    .append(
                                        $("<button data-id = '" + producto.rowid + "'>")
                                            .addClass('editar btn-ms btn-warning btn-action btn-edit')
                                            .attr('title', 'Editar producto')
                                            .html($("<i>").addClass('fa fa-pencil'))
                                    )
                                    .append(
                                        $("<button data-id = '" + producto.rowid + "'>")
                                            .addClass('agregar-piezas btn-ms btn-success btn-action btn-add')
                                            .attr('title', 'Agregar ' + formatearUnidad(producto.unidad).toLowerCase())
                                            .html($("<i>").addClass('fa fa-plus-circle'))
                                    )
                                    .append(
                                        $("<button data-id = '" + producto.rowid + "'>")
                                            .addClass('dar-baja btn-ms btn-info btn-action btn-remove')
                                            .attr('title', 'Dar de baja ' + formatearUnidad(producto.unidad).toLowerCase())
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
            precio_compra = parseFloat($("#modal_precio_compra").val()) || 0,
            precio_venta = parseFloat($("#modal_precio_venta").val()) || 0,
            // Usar enteros para cantidades (sin decimales)
            inventario_inicial = parseInt($("#modal_inventario").val()) || 0,
            unidad = $("#modal_unidad").val(),
            stock = parseInt($("#modal_stock").val()) || 0,
            unidad_stock = $("#modal_unidad_stock").val() || unidad,
            familia = $("#modal_familia").val(),
            datos_producto = [],
            utilidad = precio_venta - precio_compra;

        // Validar que el precio de venta no sea menor que el de compra
        if (utilidad < 0) {
            $("#modal_precio_venta").focus().animateCss("shake");
            $("#modal_precio_venta").parent().addClass("has-error");
            mostrarErrorModal("El precio de venta no puede ser menor que el precio de compra.");
            return;
        }

        // Validar que haya utilidad
        if (utilidad <= 0) {
            $("#modal_precio_venta").focus().animateCss("shake");
            $("#modal_precio_venta").parent().addClass("has-error");
            mostrarErrorModal("El precio de venta debe ser mayor que el precio de compra para generar utilidad.");
            return;
        }

        // Validar que la cantidad sea positiva
        if (inventario_inicial < 0) {
            $("#modal_inventario").focus().animateCss("shake");
            $("#modal_inventario").parent().addClass("has-error");
            mostrarErrorModal("La cantidad en inventario no puede ser negativa.");
            return;
        }

        // Validar que el stock mínimo sea positivo
        if (stock < 0) {
            $("#modal_stock").focus().animateCss("shake");
            $("#modal_stock").parent().addClass("has-error");
            mostrarErrorModal("El stock mínimo no puede ser negativo.");
            return;
        }

        // Preparar array de datos
        datos_producto = [
            id_producto,
            nombre_producto,
            precio_compra.toFixed(2),
            precio_venta.toFixed(2),
            utilidad.toFixed(2),
            inventario_inicial,
            unidad,
            stock,
            unidad_stock,
            familia
        ];

        var ruta = "./modulos/inventario/insertar_producto.php",
            texto_resultado = "<i class='fa fa-spinner fa-spin'></i> Registrando producto...";

        if (esta_editando) {
            // Validaciones adicionales para edición
            if (isNaN(inventario_inicial) || inventario_inicial < ayudante_cantidad) {
                $("#modal_inventario").animateCss('shake');
                $("#modal_inventario").parent().addClass('has-error');
                mostrarErrorModal("La cantidad no puede ser menor que la cantidad actual del producto.");
                return;
            }

            ruta = "./modulos/inventario/editar_producto.php";
            texto_resultado = "<i class='fa fa-spinner fa-spin'></i> Guardando cambios...";
            datos_producto.push(id_temporal_ayudante);

            console.log("Editando producto ID:", id_temporal_ayudante);
            console.log("Datos a enviar:", datos_producto);
        } else {
            console.log("Insertando nuevo producto");
            console.log("Datos a enviar:", datos_producto);
        }

        // Mostrar mensaje de procesamiento
        $("#modal_mostrar_resultados")
            .html(texto_resultado)
            .parent()
            .removeClass("alert-success alert-danger")
            .addClass('alert-info')
            .show("slow");

        deshabilitar_para_transaccion();

        $.post(ruta, { datos_producto: datos_producto })
            .done(function (data, textStatus, xhr) {
                habilitar_para_transaccion();
                console.log("Respuesta del servidor:", data);

                try {
                    var respuesta = JSON.parse(data);

                    switch (parseInt(respuesta)) {
                        case 0:
                            $("#modal_mostrar_resultados")
                                .html("<i class='fa fa-check'></i> ¡Producto guardado exitosamente!")
                                .parent()
                                .removeClass('alert-info alert-danger')
                                .addClass('alert-success')
                                .show("slow");

                            // Cerrar modal después de 1.5 segundos
                            setTimeout(function () {
                                $("#modal_agregar_producto").modal("hide");

                                // Limpiar el formulario
                                limpiar_formulario_modal();
                                $("#modal_mostrar_utilidad").hide().text("").parent().hide();

                                // Actualizar la tabla de productos
                                // Si se insertó un producto nuevo (no edición), volver a la primera página
                                if (!esta_editando) {
                                    OFFSET = 0;
                                }
                                consultar_todos_los_productos();

                                // Mostrar alerta de éxito en la página principal
                                mostrarAlertaExito();
                            }, 1500);
                            break;

                        case 1:
                            $("#modal_mostrar_resultados")
                                .html("<i class='fa fa-exclamation-circle'></i> <strong>Error en la base de datos</strong><br>No se pudo guardar el producto.")
                                .parent()
                                .removeClass('alert-info alert-success')
                                .addClass('alert-danger')
                                .show("slow");
                            break;

                        case 2:
                            $("#modal_mostrar_resultados")
                                .html("<i class='fa fa-exclamation-circle'></i> <strong>Código duplicado</strong><br>El ID del producto ya está registrado.")
                                .parent()
                                .removeClass('alert-info alert-success')
                                .addClass('alert-danger')
                                .show("slow");
                            $("#modal_id_producto").focus().animateCss("shake").parent().addClass('has-error');
                            break;

                        default:
                            $("#modal_mostrar_resultados")
                                .html("<i class='fa fa-exclamation-circle'></i> <strong>Error desconocido</strong><br>Código de error: " + respuesta)
                                .parent()
                                .removeClass('alert-info alert-success')
                                .addClass('alert-danger')
                                .show("slow");
                            break;
                    }

                } catch (error) {
                    console.error("Error parseando respuesta:", error);
                    $("#modal_mostrar_resultados")
                        .html("<i class='fa fa-exclamation-triangle'></i> <strong>Error en la respuesta</strong><br>La respuesta del servidor no es válida.")
                        .parent()
                        .removeClass('alert-info alert-success')
                        .addClass('alert-danger')
                        .show("slow");
                }

                esta_editando = false;
            })
            .fail(function (jqXHR, textStatus, errorThrown) {
                habilitar_para_transaccion();
                console.error("Error AJAX:", textStatus, errorThrown);

                var mensajeError = "Error de conexión con el servidor.";
                if (jqXHR.responseText) {
                    try {
                        var errorData = JSON.parse(jqXHR.responseText);
                        mensajeError = errorData.error || mensajeError;
                    } catch (e) {
                        // Si no es JSON, mostrar los primeros 200 caracteres
                        mensajeError = jqXHR.responseText.substring(0, 200);
                    }
                }

                $("#modal_mostrar_resultados")
                    .html("<i class='fa fa-exclamation-triangle'></i> <strong>Error de conexión</strong><br>" + mensajeError)
                    .parent()
                    .removeClass('alert-info alert-success')
                    .addClass('alert-danger')
                    .show("slow");

                esta_editando = false;
            });
    }
}

// Función auxiliar para mostrar errores en el modal
function mostrarErrorModal(mensaje) {
    $("#modal_mostrar_resultados")
        .html("<i class='fa fa-exclamation-circle'></i> " + mensaje)
        .parent()
        .removeClass('alert-success alert-info')
        .addClass('alert-danger')
        .show("slow");

    // Auto-ocultar después de 5 segundos
    setTimeout(function () {
        $("#modal_mostrar_resultados").parent().fadeOut("slow");
    }, 5000);
}

// Función para mostrar alerta de éxito en la página principal
function mostrarAlertaExito() {
    var alerta = $("#alertsuccess");
    var mensaje = esta_editando ? "El producto ha sido actualizado satisfactoriamente." :
        "El producto ha sido agregado satisfactoriamente a la base de datos.";

    alerta.find("p").text(mensaje);
    alerta.removeClass("hidden").show();

    // Auto-ocultar después de 4 segundos
    setTimeout(function () {
        alerta.fadeOut(500, function () {
            alerta.addClass("hidden");
        });
    }, 4000);
}

// Validar formulario del modal
function validar_formulario_modal() {
    var focus_fue_dado = false,
        todos_los_campos_llenos = true;

    $("#modal_agregar_producto input[data-requerido='true']").each(function () {
        if ($(this).val().trim().length <= 0 || ($(this).attr("type") == "number" && isNaN($(this).val()))) {
            todos_los_campos_llenos = false;
            $(this).parent().addClass("has-error");
            $(this).animateCss("shake");
            if (!focus_fue_dado) {
                $(this).focus();
                focus_fue_dado = true;
            }
        } else {
            $(this).parent().removeClass("has-error");
        }
    });

    return todos_los_campos_llenos;
}

// Limpiar formulario del modal
function limpiar_formulario_modal() {
    $("#modal_agregar_producto input").val("").parent().removeClass('has-error');
    $("#modal_unidad").val('unidad');
    $("#modal_unidad_stock").val('unidad');
    $("#modal_chkPorcentaje").prop('checked', false);
    $("#modal_porcentaje_utilidad").val("").parent().hide();
    $("#modal_precio_venta").prop('disabled', false);
    $("#modal_mostrar_resultados").parent().hide();
    $("#modal_mostrar_utilidad").hide().text("").parent().hide();
    esta_editando = false;
    id_temporal_ayudante = undefined;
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
    $("#modal_unidad").val('unidad');
    $("#modal_unidad_stock").val('unidad');
    $("#modal_mostrar_resultados").parent().hide();
    $("#modal_mostrar_utilidad").hide().text("").parent().hide();
}

function consultar_numero_total_productos_busqueda() {
    var callback = (arguments.length > 0 && typeof arguments[0] === 'function') ? arguments[0] : null;
    $.post('./modulos/inventario/consultar_numero_total_productos_busqueda.php', { busqueda: $("#buscar_producto").val() }, function (respuesta) {
        respuesta = JSON.parse(respuesta);
        numero_total_productos = respuesta;
        if (callback) callback();
    });
}

function consultar_todos_los_productos() {
    $.post('./modulos/inventario/consultar_todos_los_productos.php', {
        limite: LIMITE,
        offset: OFFSET
    }, function (respuesta) {
        respuesta = JSON.parse(respuesta);
        dibujar_todos_los_productos(respuesta);
        // Obtener el total y renderizar paginación
        consultar_numero_total_productos(function () {
            renderPagination(numero_total_productos);
        });
    });
}

// Render pagination UI into #pagination_inventory (always visible)
// Render pagination UI into #pagination_inventory
function renderPagination(totalItems) {
    var $container = $("#pagination_inventory");
    $container.empty();

    // Si no hay productos o el total es menor o igual al límite por página
    // pero aún así queremos mostrar la paginación si hay al menos 1 producto
    if (!totalItems || totalItems <= 0) {
        $container.closest('nav').hide();
        return;
    }

    var totalPages = Math.max(1, Math.ceil(totalItems / LIMITE));
    var currentPage = Math.min(Math.max(1, Math.floor(OFFSET / LIMITE) + 1), totalPages);

    // Solo mostrar paginación si hay más de 1 página
    // PERO: Siempre queremos que sea visible si hay al menos 1 producto
    // Así que la mostramos incluso con 1 página
    if (totalPages <= 1) {
        // Aún así mostramos la paginación con solo la página 1 activa
        $container.append('<li class="page-item active"><a class="page-link" href="#" data-page="1">1</a></li>');
        $container.closest('nav').show();
        return;
    }

    // Si hay más de una página, mostrar paginación completa
    $container.closest('nav').show();

    // Previous button
    var prevDisabled = (currentPage <= 1) ? ' disabled' : '';
    $container.append('<li class="page-item' + prevDisabled + '"><a class="page-link" href="#" data-page="' + (currentPage - 1) + '" aria-label="Anterior"><span aria-hidden="true">&laquo;</span></a></li>');

    // Page numbers
    var maxButtons = 5; // Máximo de botones a mostrar
    var startPage = Math.max(1, currentPage - Math.floor(maxButtons / 2));
    var endPage = Math.min(totalPages, startPage + maxButtons - 1);

    // Ajustar si no estamos mostrando suficientes botones
    if (endPage - startPage < maxButtons - 1) {
        startPage = Math.max(1, endPage - maxButtons + 1);
    }

    // Primera página si no está en el rango
    if (startPage > 1) {
        $container.append('<li class="page-item"><a class="page-link" href="#" data-page="1">1</a></li>');
        if (startPage > 2) {
            $container.append('<li class="page-item disabled"><span class="page-link">...</span></li>');
        }
    }

    // Números de página
    for (var p = startPage; p <= endPage; p++) {
        var active = (p === currentPage) ? ' active' : '';
        $container.append('<li class="page-item' + active + '"><a class="page-link" href="#" data-page="' + p + '">' + p + '</a></li>');
    }

    // Última página si no está en el rango
    if (endPage < totalPages) {
        if (endPage < totalPages - 1) {
            $container.append('<li class="page-item disabled"><span class="page-link">...</span></li>');
        }
        $container.append('<li class="page-item"><a class="page-link" href="#" data-page="' + totalPages + '">' + totalPages + '</a></li>');
    }

    // Next button
    var nextDisabled = (currentPage >= totalPages) ? ' disabled' : '';
    $container.append('<li class="page-item' + nextDisabled + '"><a class="page-link" href="#" data-page="' + (currentPage + 1) + '" aria-label="Siguiente"><span aria-hidden="true">&raquo;</span></a></li>');
}

// Handle pagination clicks (delegated)
$(document).on('click', '#pagination_inventory .page-link', function (e) {
    e.preventDefault();
    var page = parseInt($(this).data('page'), 10);
    if (!page || page < 1) return;
    OFFSET = (page - 1) * LIMITE;
    if (esta_buscando === true) {
        buscar_producto($("#buscar_producto").val(), true);
    } else {
        consultar_todos_los_productos();
    }
});
