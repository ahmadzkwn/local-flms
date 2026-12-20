"""Context diagram (Level 0 DFD, Gane & Sarson) for XI."""
from drawkit import Diagram

LS = 12          # flow label size
LH = LS * 1.22   # label line height
GAP = 34         # vertical distance between the in- and out-flow of one entity
W = 1040

LEFT = [
    ("Player",
     "registration & login details,\nprofile & privacy settings,\nplayer card, team join request",
     "team, league & referee listings,\njoin-request status,\nfixtures, results & personal stats"),
    ("Team Manager",
     "team & squad details,\njoin-request decisions,\nfriendly proposals & replies,\nmatch scores & disputes,\n"
     "league join / officiating requests",
     "join requests, friendly proposals,\nscores awaiting confirmation,\nfixtures & standings,\nreferee booking status"),
]
RIGHT = [
    ("League\nOrganiser",
     "league settings & rules,\nregistration decisions,\nfixture generation,\nscore approvals / rejections,\n"
     "officiating requests",
     "registration requests & waitlist,\ninvite code, score reports,\nstandings & knockout bracket"),
    ("Referee",
     "referee profile & certificate,\navailability status,\nrequest responses",
     "officiating requests,\nbooking details,\nverification status"),
    ("System\nAdministrator",
     "certificate approval /\nrejection / revocation",
     "pending certificate\nsubmissions"),
]


def h(label):
    return len(label.split("\n")) * LH + 4


def plan(col, top, gap):
    out, y = [], top
    for name, fin, fout in col:
        y_in = y + h(fin) + 4
        y_out = y_in + GAP
        out.append((name, fin, fout, y_in, y_out))
        y = y_out + 4 + h(fout) + gap
    return out, y - gap


TOP = 30
lp, lb = plan(LEFT, TOP + 60, 120)
rp, rb = plan(RIGHT, TOP, 40)
H = int(max(lb, rb) + 50)
d = Diagram(W, H, font_size=14)

PX, PW = 410, 220
ys = [p[3] for p in lp + rp] + [p[4] for p in lp + rp]
py0, py1 = min(ys) - 50, max(ys) + 50
P0 = d.process(PX, py0, PW, py1 - py0, "0", "XI Amateur\nFootball League\nManagement\nSystem", size=15)

EW = 150
for side, plan_ in (("L", lp), ("R", rp)):
    for name, fin, fout, y_in, y_out in plan_:
        ey, eh = y_in - 14, (y_out - y_in) + 28
        if side == "L":
            ex = 20
            E = d.entity(ex, ey, EW, eh, name)
            x0, x1 = ex + EW, PX
            d.edge([(x0, y_in), (x1, y_in)], E, P0, end="block")
            d.edge([(x1, y_out), (x0, y_out)], P0, E, end="block")
        else:
            ex = W - 20 - EW
            E = d.entity(ex, ey, EW, eh, name)
            x0, x1 = ex, PX + PW
            d.edge([(x0, y_in), (x1, y_in)], E, P0, end="block")
            d.edge([(x1, y_out), (x0, y_out)], P0, E, end="block")
        cx = (x0 + x1) / 2
        d.label_bg(cx, y_in - 4 - h(fin) / 2, fin, size=LS)
        d.label_bg(cx, y_out + 4 + h(fout) / 2, fout, size=LS)

d.save("dfd_context.svg", "dfd_context.drawio", name="Context Diagram")
