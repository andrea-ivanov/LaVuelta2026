import xml.etree.ElementTree as ET

class Svg(object):
    def __init__(self):
        self.raiz = ET.Element(
            'svg',
            xmlns="http://www.w3.org/2000/svg",
            version="2.0",
            viewBox="0 0 800 400",
            width="640", # Escalado para la web
            height="320"
        )

    def addPolyline(self, points, stroke, strokeWidth, fill):
        ET.SubElement(
            self.raiz,
            'polyline',
            points=points,
            stroke=stroke,
            **{'stroke-width': str(strokeWidth)},
            fill=fill
        )

    # rectángulo para el recuadro de la leyenda
    def addRect(self, x, y, width, height, fill, stroke, strokeWidth):
        ET.SubElement(
            self.raiz,
            'rect',
            x=str(x),
            y=str(y),
            width=str(width),
            height=str(height),
            fill=fill,
            stroke=stroke,
            **{'stroke-width': str(strokeWidth)}
        )

    # muestras de colores leyenda
    def addLine(self, x1, y1, x2, y2, stroke, strokeWidth):
        ET.SubElement(
            self.raiz,
            'line',
            x1=str(x1),
            y1=str(y1),
            x2=str(x2),
            y2=str(y2),
            stroke=stroke,
            **{'stroke-width': str(strokeWidth)}
        )

    def addText(self, texto, x, y, fontFamily, fontSize, style=""):
        elem = ET.SubElement(self.raiz, 'text', x=str(x), y=str(y))
        if style:
            elem.set('style', style)
        elem.set('font-family', fontFamily)
        elem.set('font-size', str(fontSize))
        elem.text = texto

    def escribir(self, nombreArchivoSVG):
        arbol = ET.ElementTree(self.raiz)
        ET.indent(arbol)
        arbol.write(nombreArchivoSVG, encoding='utf-8', xml_declaration=True)


class Altimetria:
    def __init__(self, xml_file):
        self.xml_file = xml_file
        self.ns = {'ns': 'http://www.uniovi.es'}

    def procesar(self, output_svg):
        tree = ET.parse(self.xml_file)
        root = tree.getroot()

        longitud_total_node = root.find('.//ns:longitud', self.ns)
        longitud_total = float(longitud_total_node.text) if longitud_total_node is not None else 195.4

        desnivel_node = root.find('.//ns:desnivel', self.ns)
        desnivel = desnivel_node.text if desnivel_node is not None else "3094"

        puntos = []

        # Puntos de la etapa con XPath
        salida_node = root.find('.//ns:coordenadasSalida', self.ns)
        if salida_node is not None:
            puntos.append((0.0, float(salida_node.get('altitud'))))

        for punto in root.findall('.//ns:puntosAnonimos/ns:puntoAnonimo', self.ns):
            dist_node = punto.find('ns:distancia', self.ns)
            alt_node = punto.find('ns:coordenadas', self.ns)
            if dist_node is not None and alt_node is not None:
                puntos.append((float(dist_node.text), float(alt_node.get('altitud'))))

        for hito in root.findall('.//ns:hitosImportantes/*', self.ns):
            dist_node = hito.find('ns:distancia', self.ns)
            alt_node = hito.find('ns:coordenadas', self.ns)
            if dist_node is not None and alt_node is not None:
                puntos.append((float(dist_node.text), float(alt_node.get('altitud'))))

        llegada_node = root.find('.//ns:coordenadasLlegada', self.ns)
        if llegada_node is not None:
            puntos.append((longitud_total, float(llegada_node.get('altitud'))))

        puntos.sort(key=lambda x: x[0])

        textos_custom = [
            (0.0, 'ALCOSSEBRE'),
            (6.3, 'Alcalá de Xivert'),
            (19.9, 'Les Coves de Vinromà'),
            (29.2, "La Torre d'en Doménec"),
            (44.6, 'Puerto de la Serratella'),
            (52.3, 'Albocàsser'),
            (66.1, 'Coll de la Bandereta'),
            (79.2, 'Benlloc'),
            (94.2, 'Cabanes'),
            (117.7, 'Benicàssim'),
            (120.1, 'sprintIntermedio (120km)'),
            (128.5, 'Alto del Desierto de las Palmas'),
            (139.7, 'Benicàssim'),
            (156.4, 'Puerto El Bartolo (Bonificado)'),
            (160.0, 'Alto del Desierto de las Palmas'),
            (195.4, 'CASTELLÓ')
        ]

        self.generar_svg(puntos, textos_custom, longitud_total, desnivel, output_svg)

    def generar_svg(self, puntos, textos, longitud_total, desnivel, output_svg):
        svg = Svg()

        width = 650
        height = 200
        margin_x = 55
        margin_y = 50
        base_y = margin_y + height

        max_alt = max(p[1] for p in puntos)
        if max_alt == 0:
            max_alt = 1000

        # polilínea del perfil cerrada por la base y rellena de rojo
        str_puntos = f"{margin_x},{base_y} "
        for p in puntos:
            x = margin_x + (p[0] / longitud_total) * width
            y = margin_y + height - (p[1] / max_alt) * height
            str_puntos += f"{x},{y} "
        str_puntos += f"{margin_x + width},{base_y} {margin_x},{base_y}"

        svg.addPolyline(str_puntos, 'red', '1.5', 'red')

        # cuadrícula horizontal (referencias de altitud) por encima del rojo
        for alt in range(0, int(max_alt) + 1, 100):
            y = margin_y + height - (alt / max_alt) * height
            svg.addLine(margin_x, y, margin_x + width, y, '#d9d9d9', '0.7')
            svg.addText(f"{alt} m", 12, y + 3, 'sans-serif', '8')

        svg.addLine(margin_x, margin_y, margin_x + width, margin_y, '#c0c0c0', '0.7')
        svg.addText(f"{int(max_alt)} m", 12, margin_y + 3, 'sans-serif', '8', 'font-weight: bold;')

        # cuadrícula vertical (localidades y puertos) por encima del rojo
        for t in textos:
            x = margin_x + (t[0] / longitud_total) * width
            svg.addLine(x, margin_y, x, base_y, '#d9d9d9', '0.7')
            if "sprintIntermedio" not in t[1]:
                km_texto = f"{int(round(t[0]))}km"
                svg.addText(km_texto, x, base_y + 10, 'sans-serif', '6', 'text-anchor: middle;')
            svg.addText(t[1], x, base_y + 16, 'sans-serif', '8.5', 'writing-mode: tb; glyph-orientation-vertical: 0;')

        # desnivel positivo al pie en horizontal
        svg.addText(f"Desnivel positivo: {desnivel} m", margin_x, 390, 'sans-serif', '10', 'font-weight: bold;')

        # leyenda
        svg.addRect(510, 8, 225, 34, 'white', '#c0c0c0', '0.8')
        svg.addLine(520, 20, 545, 20, 'red', '1.5')
        svg.addText("Perfil de altitud (m)", 552, 23, 'sans-serif', '8.5', 'font-weight: bold;')
        svg.addLine(520, 33, 545, 33, '#c0c0c0', '0.8')
        svg.addText(f"Guías: 100 m / km ({longitud_total} km)", 552, 36, 'sans-serif', '8')

        svg.escribir(output_svg)


if __name__ == "__main__":
    alt = Altimetria("etapaEsquema.xml")
    alt.procesar("altimetria.svg")