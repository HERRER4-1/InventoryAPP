var un_dia_en_milisegundos = (24 * 60 * 60 * 1000),
    ayudante_total = 0,
    ayudante_utilidad = 0.0,
    ayudante_productos = 0;

function Producto(numero, nombre) {
    this.numero = numero;
    this.nombre = nombre;
}

function Venta(numero_venta, fecha, nombre_producto, numero_productos, total, metodo_pago, usuario, familia, utilidad, moneda) {
    this.numero_venta = numero_venta;
    this.fecha = fecha;
    this.lista_productos = [];
    this.numero_productos = parseInt(numero_productos) || 0;
    this.total = total;
    this.metodo_pago = metodo_pago;
    this.usuario = usuario;
    this.familia = familia;
    this.utilidad = utilidad;
    this.moneda = moneda;
    this.lista_productos.push(new Producto(numero_productos, nombre_producto));
}

Venta.prototype.agrega_producto_lista = function (numero_productos, nombre_producto) {
    this.numero_productos += parseInt(numero_productos) || 0;
    this.lista_productos.push(new Producto(numero_productos, nombre_producto));
};

Venta.prototype.productos_como_html = function () {
    var foo = "";
    for (var i = this.lista_productos.length - 1; i >= 0; i--) {
        foo +=
            this.lista_productos[i].nombre.toString()
            + ": <strong>"
            + this.lista_productos[i].numero.toString()
            + "</strong>"
            + "<br>";
    }
    return foo;
};

// Obtener símbolo de moneda
function obtenerSimboloMoneda(moneda) {
    var simbolos = {
        'USD': '$',
        'VES': 'Bs.',
        'PEN': 'S/',
        'COP': '$',
        'MXN': '$',
        'ARS': '$',
        'BRL': 'R$',
        'CLP': '$',
        'GTQ': 'Q',
        'EUR': '€'
    };
    return simbolos[moneda] || '$';
}

$(document).ready(function () {
    escuchar_elementos();
    poner_fechas();
    consulta_familias(function () {
        consulta_ventas_fecha($("#fecha_inicio").val(), $("#fecha_fin").val(), $("#familia").val());
    });
    $("li#elem_reportes").addClass("active");
});

function consulta_familias(callback) {
    $.get("./modulos/familias/consultar_familias.php", function (familias) {
        var f = JSON.parse(familias);
        llena_select_familias(f);
        callback();
    });
}

function fecha_justo_ahora() {
    var d = new Date($.now());
    var año = d.getFullYear();
    var mes_temporal = d.getMonth() + 1;
    var mes = (mes_temporal < 10) ? "0" + mes_temporal : mes_temporal;
    var dia = (d.getDate() < 10) ? "0" + d.getDate() : d.getDate();
    var hora = (d.getHours() < 10) ? "0" + d.getHours() : d.getHours();
    var minutos = (d.getMinutes() < 10) ? "0" + d.getMinutes() : d.getMinutes();
    return año + "-" + mes + "-" + dia + "T" + hora + ":" + minutos;
}

function fecha_de_hoy() {
    var d = new Date($.now());
    var año = d.getFullYear();
    var mes_temporal = d.getMonth() + 1;
    var mes = (mes_temporal < 10) ? "0" + mes_temporal : mes_temporal;
    var dia = (d.getDate() < 10) ? "0" + d.getDate() : d.getDate();
    return año + "-" + mes + "-" + dia + "T00:00";
}

function fecha_de_mañana() {
    var d = new Date($.now());
    var año = d.getFullYear();
    var mes_temporal = d.getMonth() + 1;
    var mes = (mes_temporal < 10) ? "0" + mes_temporal : mes_temporal;
    var dia = (d.getDate() < 10) ? "0" + d.getDate() : d.getDate();
    return año + "-" + mes + "-" + dia + "T23:59";
}

function poner_fechas() {
    $("#fecha_inicio").val(fecha_de_hoy());
    $("#fecha_fin").val(fecha_de_mañana());
}

function escuchar_elementos() {
    $("#fecha_inicio, #fecha_fin, #familia").on("change", function () {
        consulta_ventas_fecha($("#fecha_inicio").val(), $("#fecha_fin").val(), $("#familia").val());
    });

    $("#generar_reporte").click(function () {
        $("#quitar").removeClass("content-wrapper");
        window.print();
    });
}

function llena_select_familias(familias) {
    var $contenedorFamilia = $("#familia");
    $contenedorFamilia.empty();

    familias.forEach(function (familia) {
        $contenedorFamilia.append(
            $("<option>", {
                val: familia.familia,
                text: familia.familia
            })
        );
    });
}

function consulta_ventas_fecha(fecha_inicio, fecha_fin, familia) {
    $.post('./modulos/ventas/consultar_todas_las_ventas.php', {
        fecha_inicio: fecha_inicio,
        fecha_fin: fecha_fin,
        familia: familia
    }, function (respuesta) {
        respuesta = JSON.parse(respuesta);
        if (respuesta !== false) {
            consulta_ventas_por_familia(fecha_inicio, fecha_fin);
            dibuja_tabla_ventas(respuesta);
        } else {
            // Manejar error o respuesta vacía
            $("#contenedor_tabla tbody").html('<tr><td colspan="5" class="text-center text-muted">No hay ventas en el período seleccionado</td></tr>');
        }
    });
}

function dibuja_tabla_ventas_por_familia(ventas) {
    var $contenedorReportePorFamilia = $("#contenedor_tabla_por_familia"),
        total_por_familia = 0.0,
        utilidad_por_familia = 0.0;

    $contenedorReportePorFamilia.empty();

    if (ventas.length === 0) {
        $contenedorReportePorFamilia.append(
            '<tr><td colspan="3" class="text-center text-muted">No hay datos</td></tr>'
        );
        return;
    }

    ventas.forEach(function (a) {
        total_por_familia += parseFloat(a.total);
        utilidad_por_familia += parseFloat(a.utilidad);
        $contenedorReportePorFamilia.append(
            '<tr>' +
            '<td>' + (a.familia === "" ? "--Sin familia--" : a.familia) + '</td>' +
            '<td class="text-right">' + a.total + '</td>' +
            '<td class="text-right"><strong>' + a.utilidad + '</strong></td>' +
            '</tr>'
        );
    });

    $contenedorReportePorFamilia.append(
        '<tr class="success">' +
        '<td><strong>Totales</strong></td>' +
        '<td class="text-right"><strong>' + total_por_familia.toFixed(2) + '</strong></td>' +
        '<td class="text-right"><strong>' + utilidad_por_familia.toFixed(2) + '</strong></td>' +
        '</tr>'
    );
}

function consulta_ventas_por_familia(fecha_inicio, fecha_fin) {
    $.post('./modulos/ventas/consultar_todas_las_ventas_por_familia.php', {
        fecha_inicio: fecha_inicio,
        fecha_fin: fecha_fin
    }, function (respuesta) {
        respuesta = JSON.parse(respuesta);
        if (respuesta !== false) {
            dibuja_tabla_ventas_por_familia(respuesta);
        }
    });
}

function dame_posicion_venta(ventas, numero_venta) {
    for (var i = ventas.length - 1; i >= 0; i--) {
        if (ventas[i].numero_venta === numero_venta) return i;
    }
    return -1;
}

function dibuja_tabla_ventas(ventas) {
    $("#mostrar_total, #mostrar_utilidad, #mostrar_productos").text("0");
    $("#contenedor_tabla").empty();

    if (ventas.length <= 0) {
        $("#contenedor_tabla").html(
            '<div class="text-center text-muted" style="padding: 40px;">' +
            '<i class="fa fa-shopping-cart fa-3x"></i><br>' +
            '<p>No hay ventas en el período seleccionado</p>' +
            '</div>'
        );
        return;
    }

    ayudante_total = 0;
    ayudante_utilidad = 0;
    ayudante_productos = 0;

    var ventas_totales = [];
    var ayudante_numero_venta = undefined;

    // Agrupar ventas por número de venta
    for (var i = 0; i < ventas.length; i++) {
        if (ayudante_numero_venta === ventas[i].numero_venta) {
            var posicion = dame_posicion_venta(ventas_totales, ventas[i].numero_venta);
            ventas_totales[posicion].agrega_producto_lista(ventas[i].numero_productos, ventas[i].nombre_producto);
            ventas_totales[posicion].total = parseFloat(ventas_totales[posicion].total) + parseFloat(ventas[i].total);
            ventas_totales[posicion].utilidad = parseFloat(ventas_totales[posicion].utilidad) + parseFloat(ventas[i].utilidad);
            ventas_totales[posicion].numero_productos += parseFloat(ventas[i].numero_productos);
        } else {
            ventas_totales.push(
                new Venta(
                    ventas[i].numero_venta,
                    ventas[i].fecha,
                    ventas[i].nombre_producto,
                    parseInt(ventas[i].numero_productos) || 0,
                    parseFloat(ventas[i].total),
                    ventas[i].metodo_pago,
                    ventas[i].usuario,
                    ventas[i].familia,
                    parseFloat(ventas[i].utilidad),
                    ventas[i].moneda
                )
            );
            ayudante_numero_venta = ventas[i].numero_venta;
        }
    }

    // Función para convertir código de método de pago a texto
    function obtenerMetodoPagoTexto(codigo, moneda) {
        var simbolo = obtenerSimboloMoneda(moneda);
        var metodosPago = {
            '0': simbolo + ' Efectivo',
            '1': simbolo + ' Tarjeta',
            '2': simbolo + ' Transferencia',
            '3': simbolo + ' Pago Móvil',
            '4': 'Crédito'
        };
        return metodosPago[codigo] || 'Desconocido';
    }
    // Crear tabla
    var $tabla = $(
        '<table class="table table-bordered table-striped table-hover">' +
        '<thead>' +
        '<tr class="bg-gray">' +
        '<th class="text-center">N° Venta</th>' +
        '<th class="text-center">Fecha</th>' +
        '<th>Productos</th>' +
        '<th class="text-center">Cantidad</th>' +
        '<th class="text-center">Total</th>' +
        '<th class="text-center">Utilidad</th>' +
        '<th class="text-center">Método Pago</th>' +
        '<th class="text-center">Usuario</th>' +
        '</tr>' +
        '</thead>' +
        '<tbody></tbody>' +
        '</table>'
    );

    // Llenar tabla
    ventas_totales.forEach(function (venta) {
        ayudante_total += venta.total;
        ayudante_utilidad += venta.utilidad;
        ayudante_productos += venta.numero_productos;

        var simbolo = obtenerSimboloMoneda(venta.moneda);

        $tabla.find('tbody').append(
            '<tr>' +
            '<td class="text-center">' + venta.numero_venta + '</td>' +
            '<td class="text-center">' + venta.fecha + '</td>' +
            '<td>' + venta.productos_como_html() + '</td>' +
            '<td class="text-center">' + venta.numero_productos + '</td>' +
            '<td class="text-center"><strong>' + simbolo + ' ' + venta.total.toFixed(2) + '</strong></td>' +
            '<td class="text-center">' + simbolo + ' ' + venta.utilidad.toFixed(2) + '</td>' +
            '<td class="text-center">' + obtenerMetodoPagoTexto(venta.metodo_pago, venta.moneda) + '</td>' +
            '<td class="text-center">' + venta.usuario + '</td>' +
            '</tr>'
        );
    });

    $("#contenedor_tabla").html($tabla);

    // Actualizar totales
    $("#mostrar_total").text(ayudante_total.toFixed(2));
    $("#mostrar_utilidad").text(ayudante_utilidad.toFixed(2));
    $("#mostrar_productos").text(ayudante_productos);

    $("#contenedor_tabla").hide().fadeIn(500);
}