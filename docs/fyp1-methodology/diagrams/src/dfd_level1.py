"""Level 1 DFD (Gane & Sarson) for XI. Team Manager is drawn twice (duplicate marked *)."""
from drawkit import Diagram, GREEN

W, H = 1300, 900
d = Diagram(W, H, font_size=13)
LS = 11.5  # flow label size


def lab(x, y, text):
    d.label_bg(x, y, text, size=LS)


def flow(pts, src, tgt, text=None, at=None):
    d.edge(pts, src, tgt, end="block")
    if text:
        lab(at[0], at[1], text)


# ---------------------------------------------------------------- shapes
PL = d.entity(20, 205, 130, 56, "Player")
TM = d.entity(20, 470, 130, 56, "Team Manager")

P1 = d.process(300, 55, 180, 92, "1.0", "Manage Accounts\n& Profiles")
P2 = d.process(300, 315, 180, 100, "2.0", "Manage Teams\n& Squads")
P3 = d.process(300, 575, 180, 92, "3.0", "Arrange Friendly\nMatches")

SX, SW = 570, 200
D1 = d.store(SX, 40, SW, 38, "D1", "Users")
D2 = d.store(SX, 135, SW, 38, "D2", "Players & Squads")
D3 = d.store(SX, 240, SW, 38, "D3", "Teams")
D5 = d.store(SX, 345, SW, 38, "D5", "Leagues & Registrations")
D4 = d.store(SX, 455, SW, 38, "D4", "Fixtures & Goals")

P6 = d.process(580, 590, 180, 120, "6.0", "Manage Referees\n& Officiating")
D6 = d.store(650, 790, 175, 38, "D6", "Referee Profiles")
D7 = d.store(850, 790, 190, 38, "D7", "Officiating Requests")

P5 = d.process(880, 55, 190, 100, "5.0", "Verify Results &\nUpdate Standings")
P4 = d.process(880, 470, 190, 92, "4.0", "Administer\nLeagues")
TM2 = d.entity(910, 290, 130, 56, "Team Manager*")
LO = d.entity(1150, 290, 135, 56, "League\nOrganiser")
AD = d.entity(110, 790, 140, 56, "System\nAdministrator")
RF = d.entity(1105, 790, 130, 56, "Referee")

# ---------------------------------------------------------------- Player <-> 1.0 / 2.0
flow([(65, 205), (65, 80), (300, 80)], PL, P1, "registration, profile,\nplayer card", (185, 62))
flow([(300, 122), (105, 122), (105, 205)], P1, PL, "profile &\nsearch results", (205, 141))
flow([(105, 261), (105, 340), (300, 340)], PL, P2, "join request", (205, 328))
flow([(300, 375), (65, 375), (65, 261)], P2, PL, "join status", (185, 388))

# ---------------------------------------------------------------- Team Manager <-> 2.0 / 3.0 / 6.0
flow([(150, 484), (345, 484), (345, 415)], TM, P2, "team & squad details,\njoin decisions", (245, 461))
flow([(420, 415), (420, 512), (150, 512)], P2, TM, "join requests", (240, 526))
flow([(105, 526), (105, 600), (300, 600)], TM, P3, "friendly proposal /\nreply", (210, 579))
flow([(300, 640), (65, 640), (65, 526)], P3, TM, "incoming proposals", (185, 653))
flow([(45, 526), (45, 720), (520, 720), (520, 640), (580, 640)], TM, P6)
flow([(580, 680), (540, 680), (540, 742), (25, 742), (25, 526)], P6, TM)
lab(400, 707, "officiating request")
lab(400, 755, "booking status")

# ---------------------------------------------------------------- System Administrator <-> 6.0
flow([(250, 805), (610, 805), (610, 710)], AD, P6, "certificate decision", (400, 792))
flow([(640, 710), (640, 832), (250, 832)], P6, AD, "pending certificates", (400, 845))

# ---------------------------------------------------------------- 6.0 <-> stores
d.edge([(670, 590), (670, 493)], P6, D4, end="block", start="block")
d.edge([(700, 710), (700, 790)], P6, D6, end="block", start="block")
d.edge([(740, 710), (740, 760), (945, 760), (945, 790)], P6, D7, end="block", start="block")

# ---------------------------------------------------------------- left processes <-> stores
d.edge([(480, 70), (570, 59)], P1, D1, end="block", start="block")
d.edge([(480, 130), (570, 154)], P1, D2, end="block", start="block")
d.edge([(480, 330), (570, 160)], P2, D2, end="block", start="block")
d.edge([(480, 350), (570, 259)], P2, D3, end="block", start="block")
d.edge([(480, 590), (570, 265)], P3, D3, end="block", start="block")
d.edge([(480, 610), (570, 474)], P3, D4, end="block", start="block")

# ---------------------------------------------------------------- right processes <-> stores
d.edge([(880, 75), (770, 154)], P5, D2, end="block", start="block")
d.edge([(880, 95), (770, 259)], P5, D3, end="block", start="block")
d.edge([(880, 115), (770, 364)], P5, D5, end="block", start="block")
d.edge([(880, 135), (770, 474)], P5, D4, end="block", start="block")
d.edge([(880, 510), (770, 368)], P4, D5, end="block", start="block")
d.edge([(880, 530), (770, 480)], P4, D4, end="block", start="block")

# ---------------------------------------------------------------- Team Manager* <-> 5.0 / 4.0
flow([(950, 290), (950, 155)], TM2, P5, "score, goalscorers,\nconfirm / dispute", (950, 205))
flow([(1000, 155), (1000, 290)], P5, TM2, "scores to\nverify, results", (1000, 255))
flow([(950, 346), (950, 470)], TM2, P4, "invite code /\njoin request", (950, 398))
flow([(1000, 470), (1000, 346)], P4, TM2, "registration\nstatus", (1000, 436))

# ---------------------------------------------------------------- League Organiser <-> 5.0 / 4.0 / 6.0
flow([(1180, 290), (1180, 120), (1070, 120)], LO, P5, "approve / reject\nscore", (1170, 95))
flow([(1070, 80), (1230, 80), (1230, 290)], P5, LO, "score reports,\nstandings", (1180, 48))
flow([(1180, 346), (1180, 520), (1070, 520)], LO, P4, "league setup,\nregistration decisions,\ngenerate fixtures", (1180, 430))
flow([(1070, 548), (1235, 548), (1235, 346)], P4, LO, "registrations,\nwaitlist, invite code", (1180, 580))
flow([(1265, 346), (1265, 605), (760, 605)], LO, P6, "officiating request", (870, 592))
flow([(760, 625), (1285, 625), (1285, 346)], P6, LO, "booking status", (870, 638))

# ---------------------------------------------------------------- Referee <-> 6.0
flow([(1135, 790), (1135, 700), (760, 700)], RF, P6, "profile, certificate,\navailability, responses", (1020, 718))
flow([(760, 675), (1175, 675), (1175, 790)], P6, RF, "officiating requests,\nverification status", (1020, 658))

d.text(W / 2, H - 14, "* Team Manager is drawn twice to avoid crossing lines.  "
       "Double-headed arrows to a data store show a process reading and writing it.",
       size=11, italic=True, color="#555555")
d.save("dfd_level1.svg", "dfd_level1.drawio", name="DFD Level 1")
