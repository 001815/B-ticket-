/* ============================================================
   B-TICKET BILINGUAL TOGGLE (EN / FR)
   ------------------------------------------------------------
   HOW TO USE:
   Add this one line near the bottom of every page, right before
   </body> (after jQuery is fine, jQuery is NOT required):

       <script src="lang.js"></script>

   That's it. No other changes needed. A floating EN/FR button
   will appear in the bottom-right corner of every page that
   includes this file, and the chosen language is remembered
   (via localStorage) across every page.

   HOW IT WORKS:
   This walks the visible text on the page and swaps any text
   that exactly matches an entry in the dictionary below. It does
   NOT touch <input>, <textarea>, <script>, <style>, or anything
   with a data-no-translate attribute.

   EXTENDING IT:
   If you spot text that isn't translating, just add it to the
   DICTIONARY object below in the same "English text": "Texte
   français" format — the exact text as it appears on the page,
   trimmed of extra whitespace. It will then translate everywhere
   that exact string appears, on every page, automatically.
============================================================ */

(function () {

    // Guard against this file accidentally being included twice on the
    // same page — harmless either way, but this keeps it clean.
    if (window.__bticketLangLoaded) return;
    window.__bticketLangLoaded = true;

    const DICTIONARY = {

        /* ---------- Navigation ---------- */
        "Home": "Accueil",
        "Features": "Fonctionnalités",
        "Agencies": "Agences",
        "Reviews": "Avis",
        "Login": "Connexion",
        "Register": "S'inscrire",
        "Logout": "Déconnexion",
        "Dashboard": "Tableau de bord",
        "My Profile": "Mon Profil",
        "Back": "Retour",
        "Back to Home": "Retour à l'accueil",

        /* ---------- Homepage / Search ---------- */
        "Search Available Trips": "Rechercher des trajets disponibles",
        "Departure": "Départ",
        "Destination": "Destination",
        "Select Departure": "Choisir le départ",
        "Select Destination": "Choisir la destination",
        "Travel Date": "Date de voyage",
        "Passengers": "Passagers",
        "Search": "Rechercher",
        "New Search": "Nouvelle recherche",
        "No trips found for this route on this date.": "Aucun trajet trouvé pour cet itinéraire à cette date.",
        "Try a different date or route.": "Essayez une autre date ou un autre itinéraire.",
        "Book": "Réserver",
        "Fully booked": "Complet",
        "seats left": "places restantes",
        "per seat": "par place",
        "Passenger Reviews": "Avis des passagers",
        "Real reviews from verified passengers.": "Avis réels de passagers vérifiés.",
        "No Reviews Yet": "Pas encore d'avis",
        "No Agencies Available Yet": "Aucune agence disponible pour le moment",
        "Stay Updated": "Restez informé",
        "Subscribe": "S'abonner",
        "About Us": "À propos",
        "Careers": "Carrières",
        "Partners": "Partenaires",
        "Contact": "Contact",
        "Privacy Policy": "Politique de confidentialité",
        "Terms & Conditions": "Conditions générales",

        /* ---------- Auth pages ---------- */
        "Email Address": "Adresse e-mail",
        "Password": "Mot de passe",
        "Confirm Password": "Confirmer le mot de passe",
        "Full Name": "Nom complet",
        "Phone Number": "Numéro de téléphone",
        "Phone": "Téléphone",
        "I agree to the": "J'accepte les",
        "Already have an account?": "Vous avez déjà un compte ?",
        "Login Here": "Connectez-vous ici",
        "Don't have an account?": "Vous n'avez pas de compte ?",
        "Register Here": "Inscrivez-vous ici",
        "Forgot Password": "Mot de passe oublié",
        "Forgot Password?": "Mot de passe oublié ?",
        "Remember Me": "Se souvenir de moi",
        "Sign In": "Se connecter",
        "Create Account": "Créer un compte",

        /* ---------- Booking flow ---------- */
        "Select Your Seat": "Choisissez votre siège",
        "Payment": "Paiement",
        "Booking Confirmed": "Réservation confirmée",
        "Download PDF": "Télécharger le PDF",
        "Print": "Imprimer",
        "Ticket Number": "Numéro de billet",
        "Route": "Itinéraire",
        "Seat": "Siège",
        "Amount": "Montant",
        "Rate this trip": "Évaluer ce trajet",
        "Reviewed": "Évalué",
        "Rate Your Trip": "Évaluez votre voyage",
        "Your Rating": "Votre note",
        "Submit Review": "Envoyer l'avis",
        "Cancel": "Annuler",

        /* ---------- Dashboard / admin sidebars ---------- */
        "Manage Agencies": "Gérer les agences",
        "Agency Admins": "Administrateurs d'agence",
        "Manage Buses": "Gérer les bus",
        "Manage Trips": "Gérer les trajets",
        "Manage Bookings": "Gérer les réservations",
        "Buses": "Bus",
        "Trips": "Trajets",
        "Bookings": "Réservations",
        "Payments": "Paiements",
        "Reports": "Rapports",
        "Settings": "Paramètres",
        "Routes": "Itinéraires",
        "Total Bookings": "Total des réservations",
        "Confirmed": "Confirmé",
        "Pending": "En attente",
        "Revenue": "Revenu",
        "Active": "Actif",
        "Suspended": "Suspendu",
        "Status": "Statut",
        "Actions": "Actions",
        "Total Agencies": "Total des agences",
        "Total Admins": "Total des administrateurs",
        "Assigned Agencies": "Agences assignées",
        "Total Revenue": "Revenu total",
        "This Month": "Ce mois-ci",
        "Paid": "Payé",
        "Failed": "Échoué",
        "All Agencies": "Toutes les agences",
        "All Statuses": "Tous les statuts",
        "Apply Filters": "Appliquer les filtres",
        "Export": "Exporter",
        "Add New Trip": "Ajouter un nouveau trajet",
        "Save Trip": "Enregistrer le trajet",
        "Close": "Fermer",
        "Edit": "Modifier",
        "Delete": "Supprimer",
        "View": "Voir",
        "Save": "Enregistrer",
        "Update": "Mettre à jour",
        "Update Password": "Mettre à jour le mot de passe",
        "Update Profile": "Mettre à jour le profil",
        "Welcome": "Bienvenue",
        "Toggle dark mode": "Basculer le mode sombre",

        /* ---------- Reports page ---------- */
        "Revenue (Last 12 Months)": "Revenu (12 derniers mois)",
        "Bookings (Last 12 Months)": "Réservations (12 derniers mois)",
        "Top Agencies by Revenue": "Meilleures agences par revenu",
        "Top Routes": "Meilleurs itinéraires",
        "Loading...": "Chargement...",
        "No data yet": "Aucune donnée pour le moment",
        "Platform performance over the last 12 months": "Performance de la plateforme sur les 12 derniers mois",

        /* ---------- About Us page ---------- */
        "Getting Cameroon moving, one seat at a time.": "Faire bouger le Cameroun, un siège à la fois.",
        "B-Ticket exists because booking a bus seat shouldn't mean showing up at a station and hoping for the best. We bring trusted transport agencies, real-time seat availability, and secure payment together in one place — so travelers can book with confidence, and agencies can reach more passengers.":
            "B-Ticket existe parce que réserver une place de bus ne devrait pas signifier arriver à la gare en espérant le meilleur. Nous réunissons des agences de transport fiables, la disponibilité des places en temps réel et un paiement sécurisé en un seul endroit — pour que les voyageurs réservent en toute confiance et que les agences touchent plus de passagers.",
        "Partner Agencies": "Agences partenaires",
        "Registered Passengers": "Passagers inscrits",
        "Tickets Booked": "Billets réservés",
        "Routes Covered": "Itinéraires couverts",
        "Why we built B-Ticket": "Pourquoi nous avons créé B-Ticket",
        "Intercity travel in Cameroon has always run on trusted local agencies — the problem was never the transport, it was the friction around it. Long queues, sold-out seats nobody could see coming, and no easy way to compare a route across agencies before showing up.":
            "Les voyages interurbains au Cameroun ont toujours reposé sur des agences locales fiables — le problème n'a jamais été le transport, mais les frictions qui l'entourent. Longues files d'attente, places épuisées sans préavis, et aucun moyen simple de comparer un itinéraire entre agences avant de se déplacer.",
        "B-Ticket doesn't replace the agencies that already move thousands of passengers every day — it gives them a digital storefront, and gives travelers a single place to search, compare, and book across all of them. Every ticket is tied to a real seat on a real bus, confirmed the moment payment goes through.":
            "B-Ticket ne remplace pas les agences qui transportent déjà des milliers de passagers chaque jour — il leur offre une vitrine numérique, et donne aux voyageurs un seul endroit pour rechercher, comparer et réserver auprès de toutes. Chaque billet est lié à une vraie place sur un vrai bus, confirmée dès que le paiement est effectué.",
        "Pick your route and travel date — every active agency's trips show up side by side.": "Choisissez votre itinéraire et votre date de voyage — les trajets de chaque agence active s'affichent côte à côte.",
        "Book & Pay": "Réserver et payer",
        "Choose your seat, pay by mobile money or card, and get an instant confirmation.": "Choisissez votre siège, payez par mobile money ou carte, et recevez une confirmation instantanée.",
        "Travel": "Voyager",
        "Show your QR ticket at boarding — no printing, no paperwork, no guesswork.": "Présentez votre billet QR à l'embarquement — pas d'impression, pas de paperasse, pas de doute.",
        "What we stand for": "Nos valeurs",
        "Trust First": "La confiance avant tout",
        "We only list active, verified agencies — and every booking is backed by a real ticket reference you can verify at any time.": "Nous ne listons que des agences actives et vérifiées — et chaque réservation est appuyée par une référence de billet réelle, vérifiable à tout moment.",
        "No Friction": "Sans friction",
        "From search to seat selection to payment, booking a trip should take minutes, not a trip to the station.": "De la recherche au choix du siège jusqu'au paiement, réserver un trajet devrait prendre quelques minutes, pas un déplacement à la gare.",
        "Agencies Grow With Us": "Les agences grandissent avec nous",
        "Every agency on B-Ticket gets its own dashboard to manage buses, trips, and bookings — no extra staff required.": "Chaque agence sur B-Ticket dispose de son propre tableau de bord pour gérer les bus, les trajets et les réservations — sans personnel supplémentaire.",
        "Ready to book your next trip?": "Prêt à réserver votre prochain trajet ?",
        "Compare routes across agencies and book in minutes.": "Comparez les itinéraires entre agences et réservez en quelques minutes.",
        "Find a Trip": "Trouver un trajet",

        /* ---------- Privacy Policy page ---------- */
        "Last updated:": "Dernière mise à jour :",
        "This Privacy Policy explains how B-Ticket (\"we\", \"us\") collects, uses, and protects your personal information when you use our platform to search, book, and manage bus travel.":
            "Cette politique de confidentialité explique comment B-Ticket (« nous ») collecte, utilise et protège vos informations personnelles lorsque vous utilisez notre plateforme pour rechercher, réserver et gérer vos voyages en bus.",
        "1. Information We Collect": "1. Informations que nous collectons",
        "Account information:": "Informations de compte :",
        "full name, email address, phone number, and password (stored securely, never in plain text).": "nom complet, adresse e-mail, numéro de téléphone et mot de passe (stocké de manière sécurisée, jamais en texte clair).",
        "Booking information:": "Informations de réservation :",
        "trips searched and booked, seat selections, and payment method used (we do not store full card numbers or mobile money PINs).": "trajets recherchés et réservés, sélections de sièges, et méthode de paiement utilisée (nous ne stockons pas les numéros de carte complets ni les codes PIN mobile money).",
        "Profile information:": "Informations de profil :",
        "optional details you choose to provide, such as gender, address, or a profile photo.": "détails facultatifs que vous choisissez de fournir, tels que le sexe, l'adresse ou une photo de profil.",
        "Usage information:": "Informations d'utilisation :",
        "basic activity logs (e.g. login times) used to keep your account secure and improve the Service.": "journaux d'activité de base (par ex. heures de connexion) utilisés pour sécuriser votre compte et améliorer le Service.",
        "2. How We Use Your Information": "2. Comment nous utilisons vos informations",
        "To create and manage your account.": "Pour créer et gérer votre compte.",
        "To process bookings and payments, and to generate your electronic ticket.": "Pour traiter les réservations et paiements, et générer votre billet électronique.",
        "To share necessary booking details (name, phone, seat) with the Agency operating your trip, so they can verify you at boarding.": "Pour partager les détails de réservation nécessaires (nom, téléphone, siège) avec l'Agence exploitant votre trajet, afin qu'elle puisse vous vérifier à l'embarquement.",
        "To send booking confirmations and, where enabled, trip-related notifications.": "Pour envoyer les confirmations de réservation et, si activées, les notifications liées au trajet.",
        "To detect and prevent fraud or misuse of the platform.": "Pour détecter et prévenir la fraude ou l'utilisation abusive de la plateforme.",
        "3. Who We Share Information With": "3. Avec qui nous partageons les informations",
        "We share the minimum information necessary with the transport Agency you book with, so they can operate your trip and verify your ticket. We do not sell your personal information to third parties. We may share information where required by law.":
            "Nous partageons le minimum d'informations nécessaires avec l'Agence de transport auprès de laquelle vous réservez, afin qu'elle puisse assurer votre trajet et vérifier votre billet. Nous ne vendons pas vos informations personnelles à des tiers. Nous pouvons partager des informations si la loi l'exige.",
        "4. Data Security": "4. Sécurité des données",
        "Passwords are stored using industry-standard one-way hashing and are never visible to our staff or to any Agency. We take reasonable technical measures to protect your data, but no online system can be guaranteed 100% secure.":
            "Les mots de passe sont stockés à l'aide d'un hachage à sens unique standard et ne sont jamais visibles par notre personnel ni par aucune Agence. Nous prenons des mesures techniques raisonnables pour protéger vos données, mais aucun système en ligne ne peut être garanti sécurisé à 100 %.",
        "5. Your Choices": "5. Vos choix",
        "You can review and update your profile information at any time from your account.": "Vous pouvez consulter et mettre à jour vos informations de profil à tout moment depuis votre compte.",
        "You can change your password at any time.": "Vous pouvez changer votre mot de passe à tout moment.",
        "You may request that we delete your account by contacting support.": "Vous pouvez demander la suppression de votre compte en contactant le support.",
        "6. Data Retention": "6. Conservation des données",
        "We retain booking records for as long as necessary to provide the Service, resolve disputes, and comply with legal obligations, after which they may be anonymized or deleted.":
            "Nous conservons les données de réservation aussi longtemps que nécessaire pour fournir le Service, résoudre les litiges et respecter les obligations légales, après quoi elles peuvent être anonymisées ou supprimées.",
        "7. Changes to This Policy": "7. Modifications de cette politique",
        "We may update this Privacy Policy from time to time. Material changes will be reflected by updating the \"Last updated\" date above.":
            "Nous pouvons mettre à jour cette politique de confidentialité de temps à autre. Les modifications importantes seront reflétées par la mise à jour de la date « Dernière mise à jour » ci-dessus.",
        "8. Contact Us": "8. Nous contacter",
        "If you have questions about this Privacy Policy or how your data is handled, please contact our support team through the Service.":
            "Si vous avez des questions concernant cette politique de confidentialité ou la gestion de vos données, veuillez contacter notre équipe d'assistance via le Service.",

    };

    // Build a reverse dictionary too, so switching back to English works
    const REVERSE = {};
    for (const key in DICTIONARY) {
        REVERSE[DICTIONARY[key]] = key;
    }

    const STORAGE_KEY = "bticket_lang";

    function getCurrentLang() {
        return localStorage.getItem(STORAGE_KEY) || "en";
    }

    function shouldSkip(node) {
        const tag = node.parentElement ? node.parentElement.tagName : "";
        if (["SCRIPT", "STYLE", "TEXTAREA", "INPUT", "NOSCRIPT"].includes(tag)) {
            return true;
        }
        if (node.parentElement && node.parentElement.closest("[data-no-translate]")) {
            return true;
        }
        return false;
    }

    function normalize(text) {
        return text.replace(/\s+/g, " ").trim();
    }

    function translateTextNodes(dict) {
        const walker = document.createTreeWalker(
            document.body,
            NodeFilter.SHOW_TEXT,
            null
        );

        const nodes = [];
        let current;
        while ((current = walker.nextNode())) {
            nodes.push(current);
        }

        nodes.forEach(function (node) {
            if (shouldSkip(node)) return;

            const key = normalize(node.textContent);
            if (!key) return;

            if (Object.prototype.hasOwnProperty.call(dict, key)) {
                // Whole-node replace: safe because whitespace differences
                // (line breaks in the source HTML) don't affect rendering.
                node.textContent = dict[key];
            }
        });

        // Also translate common attributes: placeholder, title, value (for buttons/inputs)
        document.querySelectorAll("[placeholder]").forEach(function (el) {
            const val = normalize(el.getAttribute("placeholder"));
            if (Object.prototype.hasOwnProperty.call(dict, val)) {
                el.setAttribute("placeholder", dict[val]);
            }
        });

        document.querySelectorAll("input[type=submit], input[type=button]").forEach(function (el) {
            const val = normalize(el.value);
            if (Object.prototype.hasOwnProperty.call(dict, val)) {
                el.value = dict[val];
            }
        });
    }

    function applyLang(lang) {
        if (lang === "fr") {
            translateTextNodes(DICTIONARY);
        } else {
            translateTextNodes(REVERSE);
        }
        localStorage.setItem(STORAGE_KEY, lang);
        updateButtonLabel(lang);
    }

    function updateButtonLabel(lang) {
        const btn = document.getElementById("bticketLangToggle");
        if (!btn) return;
        btn.textContent = lang === "fr" ? "EN" : "FR";
        btn.title = lang === "fr" ? "Switch to English" : "Passer en français";
    }

    function injectButton() {
        const btn = document.createElement("button");
        btn.id = "bticketLangToggle";
        btn.type = "button";
        btn.setAttribute("data-no-translate", "true");

        btn.style.cssText = [
            "position:fixed",
            "bottom:20px",
            "right:20px",
            "z-index:99999",
            "width:48px",
            "height:48px",
            "border-radius:50%",
            "border:none",
            "background:#0d6efd",
            "color:#fff",
            "font-weight:700",
            "font-size:13px",
            "font-family:Segoe UI,sans-serif",
            "box-shadow:0 4px 14px rgba(0,0,0,.25)",
            "cursor:pointer",
            "display:flex",
            "align-items:center",
            "justify-content:center"
        ].join(";");

        btn.addEventListener("click", function () {
            const next = getCurrentLang() === "fr" ? "en" : "fr";
            applyLang(next);
        });

        document.body.appendChild(btn);
        updateButtonLabel(getCurrentLang());
    }

    // Watches for content added after the page first loads — bookings
    // tables, trip lists, dashboard stats, etc. that arrive via AJAX
    // after the initial translation pass already ran. Whenever new
    // elements show up while French is active, translate them too.
    function watchForDynamicContent() {
        const observer = new MutationObserver(function (mutations) {
            if (getCurrentLang() !== "fr") return;

            let hasNewContent = false;
            mutations.forEach(function (m) {
                if (m.addedNodes && m.addedNodes.length > 0) {
                    hasNewContent = true;
                }
            });

            if (hasNewContent) {
                translateTextNodes(DICTIONARY);
            }
        });

        observer.observe(document.body, {
            childList: true,
            subtree: true
        });
    }

    document.addEventListener("DOMContentLoaded", function () {
        injectButton();
        watchForDynamicContent();

        const saved = getCurrentLang();
        if (saved === "fr") {
            applyLang("fr");
        }
    });

})();
