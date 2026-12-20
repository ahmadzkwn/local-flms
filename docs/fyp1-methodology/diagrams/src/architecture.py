"""Three-tier system architecture of XI (Laravel MVC)."""
from drawkit import Diagram, GREEN, LIGHT, MID

W, H = 1000, 810
d = Diagram(W, H, font_size=13)


def tier(y, h, title):
    d.rect(20, y, 740, h, "", fill="#FAFCF8", stroke=MID, sw=1.4, rx=8)
    d.text(44 + len(title) * 13 * 0.28, y + 17, title, size=13, bold=True, color=GREEN)


def box(x, y, w, h, title, body, dash=False):
    cid = d.rect(x, y, w, h, "", fill="#FFFFFF" if not dash else "#FFFFFF", stroke=GREEN, sw=1.5, rx=6, dash=dash)
    d.text(x + w / 2, y + 17, title, size=13, bold=True)
    n = len(body.split("\n"))
    d.text(x + w / 2, y + 32 + n * 7.5, body, size=11.5, color="#333333")
    return cid


# ---------------------------------------------------------------- client tier
tier(20, 140, "Client Tier")
BR = box(45, 50, 400, 92, "Web Browser (desktop & mobile)",
         "Server-rendered pages: HTML + CSS + JavaScript\n(Inter font, Material Icons, responsive layout)")
MB = box(470, 50, 270, 92, "Mobile App (FYP2 – planned)", "Consumes a JSON REST API\n(token authentication)", dash=True)

# ---------------------------------------------------------------- application tier
tier(215, 370, "Application Tier – Laravel 12 (PHP 8.3), MVC")
RT = box(45, 255, 160, 104, "Routes", "routes/web.php\n(api.php in FYP2)")
MW = box(235, 255, 200, 104, "Middleware", "auth · admin (EnsureUserIsAdmin)\nthrottle (join codes)\nPreventBackHistory · CSRF")
CT = box(465, 255, 275, 104, "Controllers (19)", "MyTeam, FriendlyResult, League,\nLeagueScore, LeagueFixture, Referee,\nOfficiatingRequest, RefereeVerification…")
VW = box(45, 420, 200, 140, "Views", "Blade templates\nlayouts/app.blade.php\nshared partials\n(team, league, referee\ncards & modals)")
SV = box(275, 420, 230, 140, "Services (business rules)", "RoundRobinScheduler · KnockoutBracket\nFixtureGenerator · LeagueMembership\nResultRecorder · StandingsService\nKnockoutProgression · GoalSheet\nTeamRecordService · RefereeBooking\nRefereeProfileService")
MD = box(535, 420, 205, 140, "Models (Eloquent ORM)", "User · Player · Team\nLeague · Fixture\nFixtureGoal\nRefereeProfile\nOfficiatingRequest")

# ---------------------------------------------------------------- data tier
tier(640, 150, "Data Tier")
DB = box(470, 675, 270, 92, "Relational Database", "MySQL (SQLite in development)\n10 domain tables + Laravel tables\n(sessions, cache, jobs)")
PD = box(45, 675, 190, 92, "Public Disk", "avatars, team crests,\ncover photos, league logos")
PV = box(255, 675, 190, 92, "Private Disk", "referee certificates\n(admin-only access)")

# ---------------------------------------------------------------- external
EX = box(800, 50, 180, 92, "WhatsApp / Telegram", "contact via deep links\n(wa.me, t.me) – no API")

# ---------------------------------------------------------------- arrows
d.edge([(150, 142), (150, 255)], BR, RT, end="block")
d.label_bg(232, 186, "HTTP request (GET / POST)", size=11.5)
d.edge([(70, 420), (70, 382), (32, 382), (32, 172), (75, 172), (75, 142)], VW, BR, end="block")
d.label_bg(75, 198, "HTML response", size=11.5)
d.edge([(605, 142), (605, 255)], MB, CT, end="block", dash=True, label="JSON API (FYP2)", label_at=(605, 186))
d.edge([(205, 307), (235, 307)], RT, MW, end="block")
d.edge([(435, 307), (465, 307)], MW, CT, end="block")
d.edge([(500, 359), (500, 385), (150, 385), (150, 420)], CT, VW, end="block", label="render", label_at=(330, 385))
d.edge([(560, 359), (560, 400), (390, 400), (390, 420)], CT, SV, end="block", label="call", label_at=(450, 400))
d.edge([(690, 359), (690, 420)], CT, MD, end="block", label="query", label_at=(690, 390))
d.edge([(505, 490), (535, 490)], SV, MD, end="block")
d.edge([(637, 560), (637, 675)], MD, DB, end="block", start="block", label="SQL (Eloquent ORM)", label_at=(637, 618))
d.edge([(310, 560), (310, 600), (140, 600), (140, 675)], SV, PD, end="block")
d.edge([(380, 560), (380, 675)], SV, PV, end="block")
d.label_bg(240, 618, "Laravel Storage API", size=11.5)
d.edge([(760, 96), (800, 96)], None, EX, end="block", dash=True)

d.save("architecture.svg", "architecture.drawio", name="Architecture")
