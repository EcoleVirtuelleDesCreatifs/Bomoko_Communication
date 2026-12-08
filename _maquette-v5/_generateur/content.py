"""Contenus éditoriaux — repris de la plaquette commerciale BOMOKO 2025 et de la charte graphique (oct. 2022)."""

# --------------------------------------------------------------- Mission (plaquette p.2)
MISSION = ("BOMOKO, agence multiculturelle à vocation panafricaine basée à Abidjan, est présente à vos côtés pour "
           "structurer votre image de marque et promouvoir votre vision par des outils de communication modernes et "
           "inclusifs, gage d'une performance et d'un écho durable.")
MISSION_2 = ("Nous construisons des stratégies de communication à forte dimension éditoriale, grâce à une connaissance "
             "profonde des besoins de nos clients, pour tous ceux qui souhaitent rayonner en Afrique francophone et au-delà.")

# --------------------------------------------------------------- Vision (plaquette p.4)
VISION_INTRO = ("En plus de dix ans d'expériences professionnelles variées sur le continent, nous avons assisté au renforcement "
                "des exigences, des attentes et des savoir-faire dans les secteurs public et privé. Les stratégies de "
                "communication doivent accompagner ce changement de paradigme.")
VISION = [
 ("Du sens et de la transparence", "Consommateurs, citoyens et société civile cherchent des références qui correspondent à leurs valeurs. La responsabilité sociale, environnementale et décisionnelle n'est plus un simple levier de communication : c'est la base d'un ancrage durable."),
 ("Créer du lien", "À l'ère de l'interaction, communiquer dépasse les produits et services. Il faut converser avec ses publics et faire corps avec les sujets qui les intéressent, dans un climat de confiance."),
 ("Démontrer plutôt que déclarer", "Au-delà d'une approche normative ou descriptive, la communication doit devenir inclusive, pédagogique et démonstrative. Il ne s'agit plus de déclarer, mais de démontrer et de proposer pour convaincre."),
 ("Du sur-mesure", "L'identité et l'image d'une personne physique ou morale exigent une approche taillée sur mesure, qui prend en compte toutes les parties prenantes, leur dimension technique et la culture des contextes concernés."),
 ("Des outils modernes", "Les outils organisationnels et technologiques de communication et de participation sont un puissant levier, dans un environnement exigeant où le temps d'attention est restreint."),
]

# --------------------------------------------------------------- Valeur ajoutée (plaquette p.7)
VALEUR = [
 ("globe2", "Une équipe multiculturelle", "Des expériences professionnelles sur différents continents, en agences de conseil en communication comme dans la mise en œuvre et le pilotage de projets institutionnels et de développement, dans le public et le privé."),
 ("compass", "Un fort leadership", "Une passion commune : écrire des stratégies puissantes, précises et engagées."),
 ("sliders", "Des narratifs adaptés", "Une détermination à adapter les narratifs, les méthodes et les ressources aux enjeux spécifiques de chacun de nos clients."),
]

# --------------------------------------------------------------- Offre d'accompagnement (plaquette p.6)
OFFRE_INTRO = "Ponctuelle ou continue, notre offre d'accompagnement est adaptable et modulable selon vos objectifs, vos besoins, au moment opportun."
OFFRE = [
 ("person-check", "Accompagnement personnalisé", [
   ("Détermination du profil client", "audits internes et externes d'image et de réputation"),
   ("Analyse situationnelle", ""),
   ("Veille média", ""),
   ("Stratégie de communication et plan d'actions", "définition et mise en place"),
   ("Coaching", "communication de crise et personal branding")]),
 ("pen", "Impact éditorial", [
   ("Stratégie à court, moyen et long terme", "notes stratégiques, plan de développement, media training"),
   ("Tribunes et plaidoyers", ""),
   ("Communiqués et dossiers de presse", ""),
   ("Supports institutionnels", "rapports annuels, rapports RSE, brochures, guides, études"),
   ("Contenus tout support", "à caractère promotionnel, informatif ou didactique"),
   ("Storytelling", "inspirer les publics ambassadeurs pour mieux faire comprendre l'ADN et les objectifs de nos clients")]),
 ("broadcast", "Influence & relations publiques", [
   ("Diffusion et analyse d'impact des messages", "campagnes médias et mobilisation de relais presse"),
   ("Animation des réseaux sociaux", ""),
   ("Relation influenceurs et leaders d'opinion", ""),
   ("Revue de presse et analyse de la performance", ""),
   ("Plans de communication", "coordination et déploiement, internes et externes, média et hors média")]),
]

# --------------------------------------------------------------- Références (plaquette p.8)
SECTEURS = [
 ("public", "Institutions publiques"),
 ("territoires", "Attractivité des territoires"),
 ("cooperation", "Coopération & développement"),
 ("entreprises", "Entreprises"),
 ("culture", "Sport, culture & médias"),
]
CLIENTS = [
 ("public", "ministere-commerce-ci", "Ministère en charge du Commerce", "Côte d'Ivoire"),
 ("public", "douanes-ivoiriennes", "Douanes ivoiriennes", "Côte d'Ivoire"),
 ("public", "ministere-commerce-exterieur-rdc", "Ministère du Commerce extérieur", "RD Congo"),
 ("public", "dgda-rdc", "Direction générale des Douanes et Accises", "RD Congo"),
 ("public", "occ-rdc", "Office congolais de contrôle", "RD Congo"),
 ("public", "dge", "Direction générale de l'Énergie", ""),
 ("territoires", "explorez-la-rdc", "Explorez la RDC, cœur de l'Afrique", "RD Congo"),
 ("territoires", "congo-land-of-opportunities", "Congo, Land of Opportunities", "Congo"),
 ("cooperation", "cooperation-allemande", "Coopération allemande", ""),
 ("cooperation", "expertise-france", "Expertise France (groupe AFD)", ""),
 ("cooperation", "water-energy-food", "Water and Energy for Food", ""),
 ("entreprises", "snpc-congo", "SNPC", "Congo"),
 ("entreprises", "seguce-rdc", "SEGUCE RDC", "RD Congo"),
 ("entreprises", "semlex-ci", "SEMLEX Côte d'Ivoire", "Côte d'Ivoire"),
 ("entreprises", "bureau-veritas", "Bureau Veritas", ""),
 ("entreprises", "sangel", "SANgel", ""),
 ("entreprises", "911-security", "911 Security", ""),
 ("culture", "federation-guineenne-football", "Fédération guinéenne de football", "Guinée"),
 ("culture", "fondation-amadou-hampate-ba", "Fondation Amadou Hampâté Bâ", ""),
 ("culture", "afriquinfos", "Afriquinfos", ""),
 ("culture", "africa24", "Africa24", ""),
]
PAYS = ["Côte d'Ivoire", "RD Congo", "Congo", "Guinée"]

# --------------------------------------------------------------- Analyses (tribunes rédigées pour le site)
POSTS = [
 dict(cat="politiques", label="Politiques publiques", img="concertation", min=7,
      title="Réformes publiques : on ne communique pas une décision, on la fait comprendre",
      excerpt="Une réforme mal expliquée devient une réforme subie. Cinq erreurs fréquentes, et la méthode pour passer de l'annonce à l'adhésion."),
 dict(cat="rse", label="RSE", img="agriculture", min=5,
      title="RSE en Afrique de l'Ouest : sortir du chèque, entrer dans la preuve",
      excerpt="Les parties prenantes ne se contentent plus d'annonces. Ce qu'une stratégie RSE crédible doit montrer, mesurer et raconter."),
 dict(cat="crise", label="Communication de crise", img="interview", min=6,
      title="Crise : les 72 premières heures se préparent bien avant la crise",
      excerpt="Rumeur sur WhatsApp, vidéo virale, mise en cause publique : pourquoi la réactivité ne s'improvise pas, et comment l'organiser."),
 dict(cat="branding", label="Country branding", img="abidjan_lagune", min=5,
      title="Country branding : un pays se raconte avant de se vendre",
      excerpt="Attirer investisseurs et visiteurs exige un récit national cohérent, porté par les institutions comme par les acteurs privés."),
 dict(cat="politiques", label="Politiques publiques", img="communaute", min=6,
      title="Parler aux territoires : la communication publique au-delà des capitales",
      excerpt="Langues locales, radios communautaires, leaders d'opinion : les canaux qui font vraiment circuler l'information publique."),
 dict(cat="agence", label="Vie de l'agence", img="atelier", min=3,
      title="Démontrer plutôt que déclarer : notre nouveau site",
      excerpt="Une agence de communication doit appliquer ses propres principes. Les choix derrière notre nouveau site."),
]
