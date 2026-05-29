// ═══════════════════════════════════════════════════
//  SCHOLARA v2 — data/books.js
// ═══════════════════════════════════════════════════

const BOOKS = [
  { id:1, bg:'#1e1b4b', title:'Deep Learning', author:'Goodfellow & al.', genre:'IA & ML', tags:['Machine Learning','Réseaux de neurones','Python'], rating:'4.9★', pages:'800 p', progress:62, sticker:'sticker-progress', stickerTxt:'62%', desc:'La référence incontournable sur le deep learning. Couvre les fondements théoriques et les applications pratiques des réseaux de neurones profonds, indispensable pour tout étudiant en IA.', reading:true },
  { id:2, bg:'#14532d', title:'Systèmes d\'Information', author:'Laudon & Laudon', genre:'SI', tags:['Systèmes d\'info','Gestion'], rating:'4.5★', pages:'620 p', progress:45, sticker:'sticker-progress', stickerTxt:'45%', desc:'Introduction complète aux systèmes d\'information dans les organisations modernes. Couvre la gestion, la sécurité et les technologies numériques.', reading:true },
  { id:3, bg:'#7c2d12', title:'Algorithmes — CLRS', author:'Cormen, Leiserson, Rivest', genre:'Algorithmique', tags:['Algorithmes','Complexité','Structures de données'], rating:'5.0★', pages:'1312 p', progress:30, sticker:'sticker-progress', stickerTxt:'30%', desc:'La bible de l\'algorithmique. Ce livre couvre en profondeur l\'analyse des algorithmes, les structures de données et les algorithmes de graphes.', reading:true },
  { id:4, bg:'#1e3a5f', title:'Clean Code', author:'Robert C. Martin', genre:'Génie logiciel', tags:['Qualité logicielle','Bonnes pratiques'], rating:'4.8★', pages:'431 p', progress:100, sticker:'sticker-done', stickerTxt:'Lu ✓', desc:'Un guide essentiel pour écrire du code propre, maintenable et de qualité professionnelle. Indispensable pour tout développeur sérieux.', done:true },
  { id:5, bg:'#4a044e', title:'Le Data Science Handbook', author:'VanderPlas', genre:'Data Science', tags:['Python','Data Science','Visualisation'], rating:'4.7★', pages:'548 p', progress:0, sticker:'sticker-new', stickerTxt:'Nouveau', desc:'Guide pratique de la data science avec Python. Couvre NumPy, Pandas, Matplotlib, Scikit-Learn avec des exemples concrets.', wish:true },
  { id:6, bg:'#134e4a', title:'Réseaux Informatiques', author:'Tanenbaum & Wetherall', genre:'Réseaux', tags:['TCP/IP','Protocoles','Sécurité réseau'], rating:'4.6★', pages:'960 p', progress:0, sticker:'sticker-ai', stickerTxt:'✨ IA', desc:'La référence mondiale pour comprendre les réseaux informatiques. De la couche physique aux protocoles applicatifs.', wish:true },
  { id:7, bg:'#1e1e2e', title:'Architecture des Ordinateurs', author:'Patterson & Hennessy', genre:'Architecture', tags:['CPU','Mémoire','RISC-V'], rating:'4.8★', pages:'680 p', progress:0, sticker:'sticker-ai', stickerTxt:'✨ IA', desc:'Le classique sur l\'architecture des ordinateurs moderne. Explication détaillée du pipeline, de la hiérarchie mémoire et des processeurs RISC-V.', wish:true },
  { id:8, bg:'#3b0764', title:'Natural Language Processing', author:'Jurafsky & Martin', genre:'NLP', tags:['NLP','Transformers','BERT'], rating:'4.9★', pages:'690 p', progress:0, sticker:'sticker-new', stickerTxt:'Nouveau', desc:'La référence complète en traitement automatique du langage naturel. Couvre les Transformers, BERT et les applications modernes.', wish:true }
];

const ANNOTATIONS = [
  { book:'Deep Learning', text:'L\'apprentissage supervisé consiste à entraîner un modèle sur des données étiquetées...', note:'Concept fondamental', color:'#eef2ff' },
  { book:'CLRS Algorithmes', text:'La complexité temporelle d\'un tri optimal est Ω(n log n) dans le pire des cas.', note:'Important pour l\'examen', color:'#fef3dc' },
  { book:'PFE', text:'L\'intégration de l\'IA améliore l\'expérience utilisateur grâce aux recommandations.', note:'Argument central', color:'#e0f5ec' },
  { book:'Clean Code', text:'Les fonctions doivent faire une seule chose, et la faire bien.', note:'Principe SRP', color:'#fdecea' }
];

const GENRES_DATA = [
  { name:'Informatique & IA', icon:'💻', count:8420, color:'#eef2ff', text:'#3730a3', border:'#c7d2fe' },
  { name:'Mathématiques',     icon:'📐', count:4210, color:'#fef3dc', text:'#92400e', border:'#fcd34d' },
  { name:'Sciences',          icon:'🧬', count:6080, color:'#e0f5ec', text:'#065f46', border:'#6ee7b7' },
  { name:'Chimie & Physique', icon:'⚗️', count:3750, color:'#fdecea', text:'#7f1d1d', border:'#fca5a5' },
  { name:'Économie',          icon:'📊', count:5100, color:'#f5f3ff', text:'#4c1d95', border:'#c4b5fd' },
  { name:'Lettres & SHS',     icon:'🏛️', count:7320, color:'#ecfeff', text:'#164e63', border:'#67e8f9' }
];