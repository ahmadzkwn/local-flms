"""Tiny diagram kit: one model -> SVG (rendered to PNG) and an editable draw.io file.

Every edge is given as absolute points (first point on the source shape, last on
the target), so the SVG and the draw.io file show exactly the same geometry.
"""
import html
import math
from xml.sax.saxutils import escape

GREEN = "#2E6417"
LIGHT = "#F3F8EF"
MID = "#9DB98A"
INK = "#222222"
FONT = "Arial, 'Liberation Sans', Inter, sans-serif"


def _lines(label):
    return label.split("\n") if label else []


class Diagram:
    def __init__(self, w, h, font_size=13):
        self.w, self.h = w, h
        self.fs = font_size
        self.svg = []
        self.cells = []  # draw.io mxCell xml strings
        self.shapes = {}  # id -> (x, y, w, h, kind)
        self._n = 0

    # ------------------------------------------------------------ helpers
    def _id(self, prefix="c"):
        self._n += 1
        return f"{prefix}{self._n}"

    def _text_svg(self, cx, cy, label, size=None, bold=False, color=INK, anchor="middle", italic=False):
        size = size or self.fs
        lines = _lines(label)
        if not lines:
            return
        lh = size * 1.22
        y0 = cy - (len(lines) - 1) * lh / 2 + size * 0.36
        weight = "bold" if bold else "normal"
        style = "italic" if italic else "normal"
        spans = "".join(
            f'<tspan x="{cx:.1f}" y="{y0 + i * lh:.1f}">{escape(t)}</tspan>' for i, t in enumerate(lines)
        )
        self.svg.append(
            f'<text font-family="{FONT}" font-size="{size}" font-weight="{weight}" font-style="{style}" '
            f'fill="{color}" text-anchor="{anchor}">{spans}</text>'
        )

    def _cell(self, cid, value, style, x, y, w, h, parent="1"):
        v = html.escape(value.replace("\n", "<br>"), quote=True) if value else ""
        self.cells.append(
            f'<mxCell id="{cid}" value="{v}" style="{style}" vertex="1" parent="{parent}">'
            f'<mxGeometry x="{x:.1f}" y="{y:.1f}" width="{w:.1f}" height="{h:.1f}" as="geometry"/></mxCell>'
        )

    def _dstyle(self, size=None, bold=False, color=INK):
        return f"fontFamily=Arial;fontSize={size or self.fs};fontColor={color};" + ("fontStyle=1;" if bold else "")

    # ------------------------------------------------------------ shapes
    def rect(self, x, y, w, h, label="", cid=None, fill="#FFFFFF", stroke=GREEN, sw=1.4, rx=0, dash=False,
             bold=False, size=None, color=INK, valign="middle", title_pad=16, editable=True):
        cid = cid or self._id("r")
        d = ' stroke-dasharray="6 4"' if dash else ""
        self.svg.append(
            f'<rect x="{x}" y="{y}" width="{w}" height="{h}" rx="{rx}" fill="{fill}" stroke="{stroke}" '
            f'stroke-width="{sw}"{d}/>'
        )
        ty = y + h / 2 if valign == "middle" else y + title_pad + (len(_lines(label)) - 1) * (size or self.fs) * 0.61
        self._text_svg(x + w / 2, ty, label, size, bold, color)
        if editable:
            style = (f"rounded={1 if rx else 0};arcSize={min(50, rx * 100 / max(1, min(w, h)) * 2):.0f};"
                     f"absoluteArcSize=0;whiteSpace=wrap;html=1;fillColor={'none' if fill == 'none' else fill};"
                     f"strokeColor={stroke};strokeWidth={sw};" + ("dashed=1;" if dash else "") +
                     ("verticalAlign=top;spacingTop=4;" if valign == "top" else "") + self._dstyle(size, bold, color))
            self._cell(cid, label, style, x, y, w, h)
        self.shapes[cid] = (x, y, w, h, "rect")
        return cid

    def ellipse(self, cx, cy, w, h, label, cid=None, fill=LIGHT, stroke=GREEN, size=None):
        cid = cid or self._id("e")
        self.svg.append(
            f'<ellipse cx="{cx}" cy="{cy}" rx="{w / 2}" ry="{h / 2}" fill="{fill}" stroke="{stroke}" stroke-width="1.3"/>'
        )
        self._text_svg(cx, cy, label, size)
        self._cell(cid, label, f"ellipse;whiteSpace=wrap;html=1;fillColor={fill};strokeColor={stroke};"
                   + self._dstyle(size), cx - w / 2, cy - h / 2, w, h)
        self.shapes[cid] = (cx - w / 2, cy - h / 2, w, h, "ellipse")
        return cid

    def actor(self, cx, top, label, cid=None, size=None):
        """Stick figure 30 x 56; label below."""
        cid = cid or self._id("a")
        s = GREEN
        hy = top + 8
        self.svg.append(
            f'<g fill="none" stroke="{s}" stroke-width="1.8" stroke-linecap="round">'
            f'<circle cx="{cx}" cy="{hy}" r="8" fill="#FFFFFF"/>'
            f'<line x1="{cx}" y1="{hy + 8}" x2="{cx}" y2="{top + 36}"/>'
            f'<line x1="{cx - 15}" y1="{top + 22}" x2="{cx + 15}" y2="{top + 22}"/>'
            f'<line x1="{cx}" y1="{top + 36}" x2="{cx - 13}" y2="{top + 56}"/>'
            f'<line x1="{cx}" y1="{top + 36}" x2="{cx + 13}" y2="{top + 56}"/></g>'
        )
        n = len(_lines(label))
        self._text_svg(cx, top + 56 + 8 + (n * (size or self.fs) * 1.22) / 2, label, size, bold=True)
        self._cell(cid, label, "shape=umlActor;verticalLabelPosition=bottom;verticalAlign=top;html=1;"
                   f"strokeColor={s};strokeWidth=2;fillColor=#FFFFFF;" + self._dstyle(size, True), cx - 15, top, 30, 56)
        self.shapes[cid] = (cx - 15, top, 30, 56, "rect")
        return cid

    def text(self, cx, cy, label, size=None, bold=False, color=INK, italic=False, w=None, h=None):
        self._text_svg(cx, cy, label, size, bold, color, italic=italic)
        lines = _lines(label)
        size = size or self.fs
        w = w or max(len(t) for t in lines) * size * 0.56 + 8
        h = h or len(lines) * size * 1.25 + 4
        self._cell(self._id("t"), label, "text;html=1;align=center;verticalAlign=middle;whiteSpace=wrap;"
                   "labelBackgroundColor=none;" + self._dstyle(size, bold, color) + ("fontStyle=2;" if italic else ""),
                   cx - w / 2, cy - h / 2, w, h)

    def label_bg(self, cx, cy, label, size=None, color=INK, italic=False):
        """Edge label with a white backing so it stays readable over lines."""
        size = size or self.fs - 1
        lines = _lines(label)
        w = max(len(t) for t in lines) * size * 0.54 + 8
        h = len(lines) * size * 1.22 + 4
        self.svg.append(f'<rect x="{cx - w / 2:.1f}" y="{cy - h / 2:.1f}" width="{w:.1f}" height="{h:.1f}" '
                        f'fill="#FFFFFF" fill-opacity="0.92"/>')
        self._text_svg(cx, cy, label, size, color=color, italic=italic)
        self._cell(self._id("t"), label, "text;html=1;align=center;verticalAlign=middle;whiteSpace=wrap;"
                   "labelBackgroundColor=#FFFFFF;" + self._dstyle(size, False, color) + ("fontStyle=2;" if italic else ""),
                   cx - w / 2, cy - h / 2, w, h)

    # Gane-Sarson DFD shapes ------------------------------------------------
    def process(self, x, y, w, h, num, name, cid=None, size=None):
        cid = cid or self._id("p")
        band = 24
        self.svg.append(
            f'<rect x="{x}" y="{y}" width="{w}" height="{h}" rx="10" fill="{LIGHT}" stroke="{GREEN}" stroke-width="1.6"/>'
            f'<line x1="{x}" y1="{y + band}" x2="{x + w}" y2="{y + band}" stroke="{GREEN}" stroke-width="1.2"/>'
        )
        self._text_svg(x + w / 2, y + band / 2, num, size, bold=True, color=GREEN)
        self._text_svg(x + w / 2, y + band + (h - band) / 2, name, size, bold=True)
        self.cells.append(
            f'<mxCell id="{cid}" value="{escape(num)}" style="swimlane;rounded=1;arcSize=12;startSize={band};'
            f'fillColor={LIGHT};swimlaneFillColor={LIGHT};strokeColor={GREEN};strokeWidth=1.6;html=1;'
            f'{self._dstyle(size, True, GREEN)}" vertex="1" parent="1"><mxGeometry x="{x}" y="{y}" width="{w}" '
            f'height="{h}" as="geometry"/></mxCell>'
        )
        self._cell(self._id("pt"), name, "text;html=1;align=center;verticalAlign=middle;whiteSpace=wrap;"
                   + self._dstyle(size, True), 4, band, w - 8, h - band - 2, parent=cid)
        self.shapes[cid] = (x, y, w, h, "rect")
        return cid

    def store(self, x, y, w, h, sid, name, cid=None, size=None):
        cid = cid or self._id("s")
        idw = 40
        self.svg.append(
            f'<rect x="{x}" y="{y}" width="{w}" height="{h}" fill="#FFFFFF" stroke="none"/>'
            f'<path d="M{x + w},{y} H{x} V{y + h} H{x + w}" fill="none" stroke="{GREEN}" stroke-width="1.6"/>'
            f'<line x1="{x + idw}" y1="{y}" x2="{x + idw}" y2="{y + h}" stroke="{GREEN}" stroke-width="1.2"/>'
        )
        self._text_svg(x + idw / 2, y + h / 2, sid, size, bold=True, color=GREEN)
        self._text_svg(x + idw + (w - idw) / 2, y + h / 2, name, size)
        self._cell(cid, "", f"shape=partialRectangle;whiteSpace=wrap;html=1;right=0;fillColor=#FFFFFF;"
                   f"strokeColor={GREEN};strokeWidth=1.6;", x, y, w, h)
        self._cell(self._id("sid"), sid, f"shape=partialRectangle;whiteSpace=wrap;html=1;left=0;top=0;bottom=0;"
                   f"fillColor=none;strokeColor={GREEN};" + self._dstyle(size, True, GREEN), 0, 0, idw, h, parent=cid)
        self._cell(self._id("snm"), name, "text;html=1;align=center;verticalAlign=middle;whiteSpace=wrap;"
                   + self._dstyle(size), idw, 0, w - idw, h, parent=cid)
        self.shapes[cid] = (x, y, w, h, "rect")
        return cid

    def entity(self, x, y, w, h, name, cid=None, size=None):
        cid = cid or self._id("x")
        self.svg.append(
            f'<rect x="{x + 4}" y="{y + 4}" width="{w}" height="{h}" fill="{MID}"/>'
            f'<rect x="{x}" y="{y}" width="{w}" height="{h}" fill="#FFFFFF" stroke="{GREEN}" stroke-width="1.8"/>'
        )
        self._text_svg(x + w / 2, y + h / 2, name, size, bold=True)
        self._cell(cid, name, f"rounded=0;whiteSpace=wrap;html=1;fillColor=#FFFFFF;strokeColor={GREEN};"
                   f"strokeWidth=1.8;shadow=1;" + self._dstyle(size, True), x, y, w, h)
        self.shapes[cid] = (x, y, w, h, "rect")
        return cid

    # ------------------------------------------------------------ geometry
    def port(self, cid, side, t=0.5):
        """Point on a shape's side: side in n/s/e/w, t = 0..1 along it."""
        x, y, w, h, kind = self.shapes[cid]
        if kind == "ellipse":
            cx, cy, a, b = x + w / 2, y + h / 2, w / 2, h / 2
            ang = {"e": 0, "w": math.pi, "n": -math.pi / 2, "s": math.pi / 2}[side]
            ang += (t - 0.5) * 1.4 * (-1 if side in "w" else 1)
            return (cx + a * math.cos(ang), cy + b * math.sin(ang))
        return {
            "n": (x + w * t, y), "s": (x + w * t, y + h),
            "w": (x, y + h * t), "e": (x + w, y + h * t),
        }[side]

    def toward(self, cid, px, py):
        """Point where the ray from the shape centre to (px, py) leaves the shape."""
        x, y, w, h, kind = self.shapes[cid]
        cx, cy = x + w / 2, y + h / 2
        dx, dy = px - cx, py - cy
        if dx == 0 and dy == 0:
            return cx, cy
        if kind == "ellipse":
            a, b = w / 2, h / 2
            k = 1 / math.sqrt((dx / a) ** 2 + (dy / b) ** 2)
        else:
            kx = (w / 2) / abs(dx) if dx else float("inf")
            ky = (h / 2) / abs(dy) if dy else float("inf")
            k = min(kx, ky)
        return cx + dx * k, cy + dy * k

    def centre(self, cid):
        x, y, w, h, _ = self.shapes[cid]
        return x + w / 2, y + h / 2

    # ------------------------------------------------------------ edges
    def edge(self, pts, src=None, tgt=None, end="block", start=None, dash=False, label=None, label_at=None,
             label_t=0.5, color=INK, sw=1.3, label_italic=False, label_size=None):
        """pts: absolute points. end/start: block | open | triangle | none."""
        d = " ".join(f"{'M' if i == 0 else 'L'}{px:.1f},{py:.1f}" for i, (px, py) in enumerate(pts))
        da = ' stroke-dasharray="6 4"' if dash else ""
        self.svg.append(f'<path d="{d}" fill="none" stroke="{color}" stroke-width="{sw}"{da}/>')
        for kind, (p_from, p_to) in ((end, (pts[-2], pts[-1])), (start, (pts[1], pts[0]))):
            if kind and kind != "none":
                self.svg.append(self._arrowhead(kind, p_from, p_to, color))

        def arrow_style(kind, where):
            if not kind or kind == "none":
                return f"{where}Arrow=none;"
            return {
                "block": f"{where}Arrow=block;{where}Fill=1;{where}Size=8;",
                "open": f"{where}Arrow=open;{where}Size=10;",
                "triangle": f"{where}Arrow=block;{where}Fill=0;{where}Size=14;",
            }[kind]

        style = ("edgeStyle=none;html=1;rounded=0;" + arrow_style(end, "end") + arrow_style(start, "start")
                 + f"strokeColor={color};strokeWidth={sw};" + ("dashed=1;" if dash else ""))
        geo_pts = ""
        cid = self._id("l")
        attrs = ""
        if src and src in self.shapes:
            x, y, w, h, _ = self.shapes[src]
            style += f"exitX={(pts[0][0] - x) / w:.4f};exitY={(pts[0][1] - y) / h:.4f};exitDx=0;exitDy=0;exitPerimeter=0;"
            attrs += f' source="{src}"'
        if tgt and tgt in self.shapes:
            x, y, w, h, _ = self.shapes[tgt]
            style += f"entryX={(pts[-1][0] - x) / w:.4f};entryY={(pts[-1][1] - y) / h:.4f};entryDx=0;entryDy=0;entryPerimeter=0;"
            attrs += f' target="{tgt}"'
        mids = pts[1:-1]
        if mids:
            geo_pts = '<Array as="points">' + "".join(f'<mxPoint x="{px:.1f}" y="{py:.1f}"/>' for px, py in mids) + "</Array>"
        self.cells.append(
            f'<mxCell id="{cid}" style="{style}" edge="1" parent="1"{attrs}><mxGeometry relative="1" as="geometry">'
            f'<mxPoint x="{pts[0][0]:.1f}" y="{pts[0][1]:.1f}" as="sourcePoint"/>'
            f'<mxPoint x="{pts[-1][0]:.1f}" y="{pts[-1][1]:.1f}" as="targetPoint"/>{geo_pts}</mxGeometry></mxCell>'
        )
        if label:
            if label_at is None:
                label_at = self._along(pts, label_t)
            self.label_bg(label_at[0], label_at[1], label, size=label_size, italic=label_italic)
        return cid

    @staticmethod
    def _along(pts, t):
        segs = [(pts[i], pts[i + 1]) for i in range(len(pts) - 1)]
        lens = [math.dist(a, b) for a, b in segs]
        target = sum(lens) * t
        for (a, b), L in zip(segs, lens):
            if target <= L and L > 0:
                f = target / L
                return a[0] + (b[0] - a[0]) * f, a[1] + (b[1] - a[1]) * f
            target -= L
        return pts[-1]

    @staticmethod
    def _arrowhead(kind, p_from, p_to, color):
        ang = math.atan2(p_to[1] - p_from[1], p_to[0] - p_from[0])
        if kind == "triangle":
            L, W, fill = 15, 8, "#FFFFFF"
        elif kind == "open":
            L, W, fill = 11, 6, "none"
        else:
            L, W, fill = 10, 4.5, color
        x, y = p_to
        bx, by = x - L * math.cos(ang), y - L * math.sin(ang)
        lx, ly = bx + W * math.sin(ang), by - W * math.cos(ang)
        rx, ry = bx - W * math.sin(ang), by + W * math.cos(ang)
        if kind == "open":
            return (f'<path d="M{lx:.1f},{ly:.1f} L{x:.1f},{y:.1f} L{rx:.1f},{ry:.1f}" fill="none" '
                    f'stroke="{color}" stroke-width="1.4"/>')
        return (f'<path d="M{lx:.1f},{ly:.1f} L{x:.1f},{y:.1f} L{rx:.1f},{ry:.1f} Z" fill="{fill}" '
                f'stroke="{color}" stroke-width="1.3"/>')

    # ------------------------------------------------------------ output
    def save(self, svg_path, drawio_path, name="Page-1"):
        svg = (f'<svg xmlns="http://www.w3.org/2000/svg" width="{self.w}" height="{self.h}" '
               f'viewBox="0 0 {self.w} {self.h}"><rect width="100%" height="100%" fill="#FFFFFF"/>'
               + "".join(self.svg) + "</svg>")
        with open(svg_path, "w", encoding="utf8") as f:
            f.write(svg)
        xml = (f'<mxfile host="drawkit"><diagram name="{escape(name)}" id="d1"><mxGraphModel dx="{self.w}" '
               f'dy="{self.h}" grid="1" gridSize="10" guides="1" tooltips="1" connect="1" arrows="1" fold="1" '
               f'page="1" pageScale="1" pageWidth="{self.w}" pageHeight="{self.h}" math="0" shadow="0"><root>'
               '<mxCell id="0"/><mxCell id="1" parent="0"/>' + "".join(self.cells) +
               "</root></mxGraphModel></diagram></mxfile>")
        with open(drawio_path, "w", encoding="utf8") as f:
            f.write(xml)
