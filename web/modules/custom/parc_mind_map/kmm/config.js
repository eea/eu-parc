// PARC knowledge map: settings. Loaded as config.js before the page's code (window.KMM_CONFIG).
// Edit page/config.js and run ./build.sh page (it is copied to dist/config.js). To try a change on a published page,
// dist/config.js can also be edited in place: reload the page, no rebuild needed.
window.KMM_CONFIG = {
  // Audiences (the selector in the legend card): the rank of each type, 1 = most relevant. The ranks order the
  // legend; the first type is gathered at the centre when an audience is chosen with nothing at the centre.
  // From the "Relevance for audience" table; "keyword" ranks the Keywords / Topics.
  audiences: {
    "All audiences":         { "article": 4, "finding": 3, "health-effect": 2, "chemical": 1, "project": 6, "project-topic": 7, "thematic-area": 9, "keyword": 5, "partner": 10 },
    "Scientists":            { "article": 1, "finding": 2, "health-effect": 4, "chemical": 3, "project": 5, "project-topic": 9, "thematic-area": 7, "keyword": 8, "partner": 10 },
    "Regulators":            { "article": 8, "finding": 4, "health-effect": 3, "chemical": 2, "project": 5, "project-topic": 6, "thematic-area": 7, "keyword": 9, "partner": 10 },
    "Health professionals":  { "article": 4, "finding": 2, "health-effect": 1, "chemical": 3, "project": 7, "project-topic": 9, "thematic-area": 8, "keyword": 5, "partner": 10 },
    "Policy-makers":         { "article": 5, "finding": 6, "health-effect": 7, "chemical": 8, "project": 2, "project-topic": 3, "thematic-area": 4, "keyword": 9, "partner": 10 },
  },
  // the audience a first visit starts with (also what an address without ?viewer= means)
  defaultAudience: "All audiences",
  // audiences shown but not yet available: greyed out, "coming soon" (the selector and the tour's viewer buttons)
  comingSoon: ["Policy-makers"],
  // the full findings (with the chemicals and health effects as the papers name them) are on the map only for
  // audiences that rank findings at this rank or better (2: Scientists, Health professionals)
  fullFindingsRank: 2,

  // the legend's descriptions (+ / −) per type; Keywords / Topics has a text for each of its two kinds
  legendTexts: {
    "partner": "Discover the organisations that contribute to PARC’s research and activities.",
    "article": "Explore all scientific papers published by PARC and their connections to projects, chemicals, health effects and findings",
    "project": "Explore what PARC’s research teams are working on and what each project aims to achieve.",
    "chemical": "Explore the substances, chemical groups and mixtures studied by PARC, and discover the findings associated to them.",
    "health-effect": "Explore the health outcomes and biological changes researchers studied in people, animals or laboratory models.",
    "environmental-effect": "Discover how a chemical or activity may affect air, water, soil, living organisms and ecosystems.",   // no such type in the data yet
    "finding": "Explore key results drawn from scientific publications, including what researchers observed and whether they found a link between a chemical and an effect.",
    "keyword": [["Keywords", "Discover the terms that are used throughout all the research and publications."],
                ["Project topics", "Explore the specific research areas addressed by PARC’s projects."]],
  },

  // the tour's viewers (welcome screen, card 6, the home button's choice): the item the tour starts at, the hint under
  // the button, and the audience the viewer sets. icon: one of policy, researcher, health, regulator, curious.
  tourViewers: [
    { label: "Policy maker", icon: "policy", type: "project", start: "project-1043", hint: "Starts at a policy project", audience: "Policy-makers" },
    { label: "Researcher", icon: "researcher", type: "project", start: "project-1426", hint: "Starts at a research project", audience: "Scientists" },
    { label: "Health professional", icon: "health", type: "health-effect", start: "health-effect-Nervous system disruption",
      hint: "Starts at a health effect", audience: "Health professionals" },
    { label: "Regulator", icon: "regulator", type: "chemical", start: "chemical-Pesticides", hint: "Starts at a chemical", audience: "Regulators" },
    { label: "Just curious", icon: "curious", type: "keyword", start: "keyword-metals", hint: "Starts at a broad keyword",
      gloss: "the subjects that projects and publications share", audience: "All audiences" },
  ],

  // names on the map: with an item at the centre only items at most `hops` links away are named; the first
  // `landmarks` names are bold (the most connected in the overview, the nearest to the centre item)
  labels: { hops: 2, landmarks: 8 },

  // the evidence matrix shows chemicals with at least this many publications ("show more" switches to the second)
  matrixMinPublications: [5, 3],
};
