// Standard-Kursangebot: Vorlage für neue Jahrgänge und Angebot ohne Server.
// Der Server liest diese Datei ebenfalls (src/Services/Kursangebot.php) – zwischen den Markierungen muss reines JSON stehen.
// aufgabenfelder: Titel der Aufgabenfelder I-III
// faecher: Name, Aufgabenfeld (af), Hinweis (note) und angebotene Halbjahre je Fach (immer = gesetzlich vorgeschrieben,
//          nicht abwählbar). Eine Quelle für Planer (SUBJECTS), Pflichtkurse und die Kursangebotsseite des Servers.
// zusatz:  Zusatzkurse (nur solche, die im Kurswahlformular der Schule stehen)
// sport:   Kürzel → Name und angebotene Kurse je Halbjahr Q1–Q4
const KURSANGEBOT_STANDARD = /*JSON*/{
 "aufgabenfelder": {
  "1":{"titel":"Aufgabenfeld I","untertitel":"sprachlich-literarisch-künstlerisch"},
  "2":{"titel":"Aufgabenfeld II","untertitel":"gesellschaftswissenschaftlich"},
  "3":{"titel":"Aufgabenfeld III","untertitel":"mathematisch-naturwissenschaftlich-technisch"}
 },
 "faecher": [
  {"id":"de","name":"Deutsch","af":1,"sems":[1,2,3,4],"immer":true},
  {"id":"en","name":"Englisch","af":1,"sems":[1,2,3,4]},
  {"id":"fr","name":"Französisch","af":1,"sems":[1,2,3,4]},
  {"id":"la","name":"Latein","af":1,"sems":[1,2,3,4]},
  {"id":"sp","name":"Spanisch","af":1,"sems":[1,2,3,4]},
  {"id":"mu","name":"Musik","af":1,"sems":[1,2,3,4]},
  {"id":"ku","name":"Bildende Kunst","af":1,"sems":[1,2,3,4]},
  {"id":"ds","name":"Darstellendes Spiel","af":1,"sems":[1,2,3,4],"note":"nur Grundkurs, nur als Referenzfach der 5. PK"},
  {"id":"ge","name":"Geschichte","af":2,"sems":[1,2,3,4]},
  {"id":"geb","name":"Geschichte bilingual","af":2,"sems":[1,2,3,4],"note":"für den bilingualen Zug"},
  {"id":"pw","name":"Politikwissenschaft","af":2,"sems":[1,2,3,4]},
  {"id":"pwb","name":"Politikwissenschaft bilingual","af":2,"sems":[1,2,3,4],"note":"für den bilingualen Zug"},
  {"id":"geo","name":"Geografie","af":2,"sems":[1,2,3,4]},
  {"id":"phi","name":"Philosophie","af":2,"sems":[1,2,3,4]},
  {"id":"psy","name":"Psychologie","af":2,"sems":[1,2],"note":"kein Prüfungsfach"},
  {"id":"sw","name":"Sozialwissenschaften","af":2,"sems":[1,2,3,4],"note":"nur als 2. Leistungskurs, mit Wahlpflicht in Klasse 10"},
  {"id":"ma","name":"Mathematik","af":3,"sems":[1,2,3,4],"immer":true},
  {"id":"ph","name":"Physik","af":3,"sems":[1,2,3,4]},
  {"id":"ch","name":"Chemie","af":3,"sems":[1,2,3,4]},
  {"id":"bi","name":"Biologie","af":3,"sems":[1,2,3,4]},
  {"id":"inf","name":"Informatik","af":3,"sems":[1,2,3,4],"note":"nur mit Wahlpflicht in Klasse 10"}
 ],
 "zusatz": [
  {"id":"z_ks","name":"Kreatives Schreiben","sems":[1,2,3,4]},
  {"id":"z_toefl","name":"TOEFL","sems":[1,2,3,4]},
  {"id":"z_endeb","name":"Debating (Englisch)","sems":[1,2]},
  {"id":"z_tg","name":"Textiles Gestalten","sems":[1,2,3,4]},
  {"id":"z_chor","name":"Ensemble Chor","sems":[1,2,3,4]},
  {"id":"z_band","name":"Big Band","sems":[1,2,3,4]},
  {"id":"z_sub","name":"Studium und Beruf","sems":[1,2,3,4]},
  {"id":"z_pwdeb","name":"Debating (Politikwissenschaft)","sems":[3,4]},
  {"id":"z_gere","name":"Geschichte und Religion","sems":[1,2,3,4]},
  {"id":"z_rt","name":"Relativitätstheorie","sems":[1,2,3,4]},
  {"id":"z_astro","name":"Astronomie","sems":[1,2,3,4]}
 ],
 "sport": {
  "katalog": {"A1":"Leichtathletik","B1":"Basketball","B3":"Fußball","B4":"Handball","B5":"Hockey","B6":"Rugby","B7":"Volleyball","B8":"Badminton","B10":"Tischtennis","B12":"Ultimate Frisbee","C1":"Geräteturnen","D1":"Gymnastik/Tanz","E1":"Schwimmen","G2":"Rudern","H1":"Fitness"},
  "sems": [
   ["A1","B1","B3","B4","B5","B6","B7","B8","B10","B12","C1","D1","E1","G2","H1"],
   ["A1","B1","B3","B4","B5","B6","B7","B8","B10","B12","C1","D1","E1","G2","H1"],
   ["A1","B1","B3","B4","B5","B6","B7","B8","B10","B12","C1","D1","E1","G2","H1"],
   ["A1","B1","B3","B4","B5","B6","B7","B8","B10","B12","C1","D1","E1","G2","H1"]
  ]
 }
}/*JSON*/;
