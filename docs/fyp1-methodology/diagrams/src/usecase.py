"""Use case diagram for XI (overall use case diagram)."""
from drawkit import Diagram, GREEN, MID

W = 1000
UCW, UCH, GAP, HEAD = 238, 42, 50, 34
LX, RX, PW, TOP0 = 170, 510, 320, 116

# --- lay out packages first (to size the boundary), draw afterwards -------------
LEFT = [
    ("Account & Profile", [("login", "Log in / log out"), ("register", "Register account"),
                           ("profile", "Manage profile &\nprivacy settings"),
                           ("search", "Search teams, players,\nleagues & referees"),
                           ("view", "View fixtures, standings\n& knockout bracket")]),
    ("Player", [("card", "Create / link\nplayer card"), ("join_team", "Request to join a team")]),
    ("Referee Profile & Verification", [("ref_reg", "Register referee profile\n& upload certificate"),
                                        ("avail", "Toggle availability"),
                                        ("respond", "Accept / decline / withdraw\nofficiating request"),
                                        ("verify", "Verify referee certificate")]),
]
RIGHT = [
    ("Team Management", [("create_team", "Create team\n(one per manager)"),
                         ("+contact", "Provide WhatsApp /\nTelegram contact link"),
                         ("squad", "Manage squad roster\n(GK / DEF / MID / FWD)"),
                         ("approve_join", "Approve / reject\njoin request"),
                         ("join_league", "Join league via\ninvite code / request")]),
    ("Matches & Results", [("propose", "Propose friendly match"), ("answer", "Accept / decline\nfriendly proposal"),
                           ("log", "Log match score\n& goalscorers"), ("confirm", "Confirm / dispute\nopponent's score"),
                           ("correct", "Request result correction")]),
    ("League Administration", [("create_league", "Create league\n(round robin / knockout)"),
                               ("review", "Review registrations\n& waitlist"), ("generate", "Generate fixtures"),
                               ("approve_score", "Approve / reject\nscore report"),
                               ("+standings", "Update standings\nautomatically")]),
    ("Referee Hiring", [("hire", "Send officiating request")]),
]
EXTRA = 24  # extra gap above an «include»d use case


def plan(column, x, gap_between):
    out, y = [], TOP0
    for title, ucs in column:
        h = HEAD + len(ucs) * GAP + EXTRA * sum(k.startswith("+") for k, _ in ucs) + 6
        out.append((x, y, title, ucs, h))
        y += h + gap_between
    return out, y - gap_between


left_plan, lb = plan(LEFT, LX, 30)
right_plan, rb = plan(RIGHT, RX, 16)
bottom = max(lb, rb) + 20
H = bottom + 70
d = Diagram(W, H, font_size=13)
d.rect(150, 70, 700, bottom - 70, "XI – Amateur Football League Management System", fill="none", stroke=GREEN,
       sw=2, bold=True, size=14, valign="top", title_pad=22, color=GREEN)

UC = {}
for x, y, title, ucs, h in left_plan + right_plan:
    d.rect(x, y, PW, h, title, fill="none", stroke=MID, sw=1.2, bold=True, size=12, valign="top", title_pad=15,
           color=GREEN, rx=6)
    cy = y + HEAD + GAP / 2
    for k, label in ucs:
        if k.startswith("+"):
            cy += EXTRA
        UC[k.lstrip("+")] = d.ellipse(x + PW / 2, cy, UCW, UCH, label)
        cy += GAP

# --- actors ---------------------------------------------------------------------
LA, RA = 75, W - 75
A = {}
def uc_y(k):
    return d.centre(UC[k])[1]
A["ru"] = d.actor(LA, uc_y("profile") - 34, "Registered\nUser")
A["guest"] = d.actor(LA, 100, "Guest")
A["player"] = d.actor(LA, (uc_y("card") + uc_y("join_team")) / 2 - 30, "Player")
A["referee"] = d.actor(LA, uc_y("avail") - 20, "Referee")
A["admin"] = d.actor(LA, uc_y("verify") + 50, "System\nAdministrator")
A["manager"] = d.actor(RA, uc_y("propose") - 50, "Team\nManager")
A["organiser"] = d.actor(RA, uc_y("generate") - 30, "League\nOrganiser")


def anchor(a):
    x, y, w, h, _ = d.shapes[A[a]]
    cx = x + w / 2
    return (cx + 20, y + 28) if cx < W / 2 else (cx - 20, y + 28)


def assoc(a, uc):
    ax, ay = anchor(a)
    ex, ey, ew, eh, _ = d.shapes[UC[uc]]
    side = "w" if ax < ex else "e"
    p = d.port(UC[uc], side)
    d.edge([(ax, ay), p], tgt=UC[uc], end="none", sw=1.1)


for a, ucs in {
    "guest": ["login", "register"],
    "ru": ["login", "profile", "search", "view"],
    "player": ["card", "join_team"],
    "referee": ["ref_reg", "avail", "respond"],
    "admin": ["verify"],
    "manager": ["create_team", "squad", "approve_join", "join_league", "propose", "answer", "log", "confirm",
                "correct", "hire"],
    "organiser": ["create_league", "review", "generate", "approve_score", "hire"],
}.items():
    for uc in ucs:
        assoc(a, uc)


def include(a, b):
    p1, p2 = d.port(UC[a], "s"), d.port(UC[b], "n")
    d.edge([p1, p2], src=UC[a], tgt=UC[b], end="open", dash=True, sw=1.1)
    d.label_bg(p1[0] + 44, (p1[1] + p2[1]) / 2, "«include»", size=11, italic=True)


include("create_team", "contact")
include("approve_score", "standings")

# --- generalisation: role actors -> Registered User ------------------------------
rx, ry, rw, rh, _ = d.shapes[A["ru"]]
TL, TR, OVER = 16, W - 16, 30
lows = []
for a in ["player", "referee", "admin"]:
    x, y, w, h, _ = d.shapes[A[a]]
    d.edge([(x - 2, y + 22), (TL, y + 22)], end="none", sw=1.1)
    lows.append(y + 22)
d.edge([(TL, max(lows)), (TL, ry + 22), (rx - 3, ry + 22)], tgt=A["ru"], end="triangle", sw=1.1)
lows = []
for a in ["manager", "organiser"]:
    x, y, w, h, _ = d.shapes[A[a]]
    d.edge([(x + w + 2, y + 22), (TR, y + 22)], end="none", sw=1.1)
    lows.append(y + 22)
# right-hand roles: up the right margin, over the boundary, down the left margin into the same tree
d.edge([(TR, max(lows)), (TR, OVER), (TL, OVER), (TL, ry + 22)], end="none", sw=1.1)

d.text(500, H - 34, "Player, Referee, System Administrator, Team Manager and League Organiser are specialisations of "
       "Registered User; one account may hold several roles.", size=11, italic=True, color="#555555", w=940)
d.save("usecase.svg", "usecase.drawio", "Use Case Diagram")
print("H =", H)
