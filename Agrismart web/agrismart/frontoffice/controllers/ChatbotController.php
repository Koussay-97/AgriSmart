<?php
/**
 * frontoffice/controllers/ChatbotController.php
 * Chatbot agricole intelligent pour l'utilisateur connecté (agriculteur ou expert).
 * Sécurité : CSRF vérifié via en-tête X-CSRF-Token ou champ csrf_token ; sorties utilisateur échappées (XSS).
 */
class ChatbotController extends Controller
{
    public function index(): void
    {
        $user = $this->requireAccount();
        $this->render('chatbot', compact('user'));
    }

    public function reply(): void
    {
        $user = $this->requireAccount();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit;
        }

        $raw     = file_get_contents('php://input');
        $payload = json_decode($raw, true);
        $token   = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($payload['csrf_token'] ?? ($_POST['csrf_token'] ?? '')));
        if (!csrf_verify($token)) {
            http_response_code(419);
            $this->jsonResponse(['reply' => 'Jeton de sécurité invalide. Rechargez la page.']);
            return;
        }

        $message = trim((string) ($payload['message'] ?? ($_POST['message'] ?? '')));

        if (mb_strlen($message) === 0 || mb_strlen($message) > 500) {
            $this->jsonResponse(['reply' => 'Votre message est vide ou trop long (max 500 caractères).']);
            return;
        }

        if (!isset($_SESSION['chatbot_history'])) {
            $_SESSION['chatbot_history'] = [];
        }
        $_SESSION['chatbot_history'][] = ['role' => 'user', 'text' => $message];
        if (count($_SESSION['chatbot_history']) > 40) {
            array_splice($_SESSION['chatbot_history'], 0, 2);
        }

        $reply = $this->genererReponse($message, $user);

        $_SESSION['chatbot_history'][] = ['role' => 'bot', 'text' => $reply];

        $this->jsonResponse(['reply' => $reply]);
    }

    public function reset(): void
    {
        $this->requireAccount();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit;
        }
        $raw     = file_get_contents('php://input');
        $payload = json_decode($raw, true);
        $token   = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($payload['csrf_token'] ?? ($_POST['csrf_token'] ?? '')));
        if (!csrf_verify($token)) {
            http_response_code(419);
            $this->jsonResponse(['ok' => false]);
            return;
        }
        $_SESSION['chatbot_history'] = [];
        $this->jsonResponse(['ok' => true]);
    }

    private function genererReponse(string $message, Utilisateur $user): string
    {
        $msg       = mb_strtolower($message);
        $region    = $user instanceof Agriculteur ? $user->getRegion() : '';
        $safeNom   = e($user->getNom());
        $safeMsg   = e($message);
        $safeReg   = e($region);

        if ($this->contient($msg, ['bonjour', 'bonsoir', 'salut', 'salam', 'hi', 'hello'])) {
            return "Bonjour {$safeNom} ! Je suis votre assistant agricole AgriSmart. Je peux vous aider sur : les maladies des cultures, l'irrigation, la fertilisation, les types de sol, la météo et les rendez-vous.";
        }

        if ($this->contient($msg, ['merci', 'shokran', 'thank'])) {
            return "Avec plaisir ! N'hésitez pas si vous avez d'autres questions sur votre exploitation.";
        }

        if ($this->contient($msg, ['rendez-vous', 'rdv', 'expert', 'conseiller', 'consultation'])) {
            return "Pour échanger avec un expert, ouvrez la section <strong>Consultations</strong> ou planifiez un créneau dans <strong>Rendez-vous</strong>.";
        }

        if ($this->contient($msg, ['maladie', 'parasite', 'champignon', 'rouille', 'mildiou', 'virus', 'bactérie', 'insecte', 'puceron', 'doryphore'])) {
            return $this->repondreMaladie($msg, $region, $safeReg);
        }

        if ($this->contient($msg, ['irrigation', 'arrosage', 'eau', 'goutte', 'aspersion', 'sécheresse', 'humidité'])) {
            return $this->repondreIrrigation($msg, $region, $safeReg);
        }

        if ($this->contient($msg, ['sol', 'terre', 'engrais', 'fertilisation', 'azote', 'phosphore', 'potassium', 'ph', 'argile', 'sable', 'limon', 'calcaire', 'compost'])) {
            return $this->repondreSol($msg);
        }

        if ($this->contient($msg, ['blé', 'orge', 'céréale'])) {
            return "Pour les <strong>céréales</strong> en Tunisie : semez en novembre-décembre. Apportez 100 kg/ha d'azote en deux fractions (tallage + montaison). Surveillez la rouille jaune et le piétin-échaudage dès mars.";
        }
        if ($this->contient($msg, ['olive', 'olivier'])) {
            return "<strong>Olivier</strong> : taille de formation tous les 3 ans, élagage annuel des gourmands. Irrigation déficitaire contrôlée en été (2–3 L/arbre/j). Traitez contre la mouche de l'olive dès août avec des pièges jaunes.";
        }
        if ($this->contient($msg, ['tomate', 'poivron', 'concombre', 'courgette', 'serre'])) {
            return "<strong>Maraîchage sous serre</strong> : ventilez pour éviter les maladies fongiques. Fertilisation foliaire au calcium et magnésium. Rotation des cultures obligatoire tous les 2 ans.";
        }
        if ($this->contient($msg, ['datte', 'palmier'])) {
            return "<strong>Palmier dattier</strong> : pollinisation manuelle en mars-avril. Besoin en eau : 100–150 L/arbre/j en été. Protégez des pucerons et du bayoud par désinfection des outils.";
        }

        if ($this->contient($msg, ['météo', 'meteo', 'pluie', 'chaleur', 'gel', 'vent', 'sirocco', 'saison', 'automne', 'printemps', 'été', 'hiver'])) {
            return $this->repondreMeteo($msg, $region, $safeReg);
        }

        if ($this->contient($msg, ['conseil', 'priorité', 'appliqué', 'suivi'])) {
            return "Dans votre section <strong>Rendez-vous → Conseils</strong>, vous pouvez suivre chaque recommandation et la marquer comme appliquée. Pour un avis d'expert en ligne, utilisez <strong>Consultations</strong>.";
        }

        if ($region !== '' && $this->contient($msg, ['région', 'zone', 'local', 'ici', 'gouvernorat'])) {
            return $this->repondreRegion($region, $safeReg);
        }

        if ($this->contient($msg, ['aide', 'help', 'que faire', 'comment', 'quel', 'quelle'])) {
            return "Je peux vous aider sur :<br>• <strong>Maladies &amp; parasites</strong><br>• <strong>Irrigation &amp; eau</strong><br>• <strong>Sol &amp; fertilisation</strong><br>• <strong>Cultures</strong> (blé, olive, tomate, datte…)<br>• <strong>Météo &amp; saisons</strong><br>• <strong>Rendez-vous &amp; consultations</strong>";
        }

        return "Je n'ai pas encore de réponse précise sur « {$safeMsg} ». Pour ce sujet, je vous recommande de <a href=\"" . e(url('rendez-vous-form')) . "\">planifier un rendez-vous</a> ou d'ouvrir une <a href=\"" . e(url('consultation-form')) . "\">consultation</a> avec un expert AgriSmart.";
    }

    private function repondreMaladie(string $msg, string $region, string $safeReg): string
    {
        if ($this->contient($msg, ['rouille'])) {
            return "<strong>Rouille jaune</strong> : pustules jaune-orangé sur les feuilles. Traitez avec du propiconazole (0,5 L/ha) dès les premiers symptômes. Prévenez par des variétés résistantes.";
        }
        if ($this->contient($msg, ['mildiou'])) {
            return "<strong>Mildiou</strong> : favorisé par l'humidité &gt; 90% et 15–25 °C. Traitez au cuivre (bouillie bordelaise) en préventif, aérez vos cultures et évitez d'arroser le feuillage.";
        }
        if ($this->contient($msg, ['puceron'])) {
            return "<strong>Pucerons</strong> : pièges jaunes collants, savon noir dilué (2 %) en bio, et favorisez les coccinelles.";
        }
        $conseils = "Pour identifier une maladie, observez la forme des lésions, la couleur et la localisation (feuille, tige, racine). ";
        if (in_array($region, ['Sfax', 'Gabès', 'Médenine', 'Tozeur', 'Kébili'], true)) {
            $conseils .= "Dans votre région aride ({$safeReg}), les stress hydriques favorisent surtout les pourritures racinaires.";
        } else {
            $conseils .= "Dans les régions humides du Nord, surveillez surtout les champignons en automne et au printemps.";
        }
        return $conseils . " Consultez un expert via <strong>Consultations</strong> ou <strong>Rendez-vous</strong>.";
    }

    private function repondreIrrigation(string $msg, string $region, string $safeReg): string
    {
        $aride = in_array($region, ['Sfax', 'Gabès', 'Médenine', 'Tozeur', 'Kébili', 'Gafsa', 'Sidi Bouzid', 'Kasserine'], true);
        if ($this->contient($msg, ['goutte'])) {
            return "<strong>Irrigation goutte-à-goutte</strong> : économise 40–60 % d'eau par rapport à l'aspersion. Positionnez les goutteurs à 30 cm de la plante avec un filtre 120 mesh minimum.";
        }
        if ($aride) {
            return "<strong>Irrigation</strong> : dans votre région ({$safeReg}), privilégiez le goutte-à-goutte tôt le matin pour limiter l'évaporation et suivez vos volumes dans le module <strong>Irrigation</strong>.";
        }
        $regTxt = $safeReg !== '' ? " ({$safeReg})" : '';
        return "<strong>Irrigation</strong> : dans votre région{$regTxt}, consultez la page <strong>Météo</strong> avant d'arroser pour profiter des pluies annoncées et optimiser vos apports.";
    }

    private function repondreSol(string $msg): string
    {
        if ($this->contient($msg, ['ph', 'acidité', 'alcalin'])) {
            return "<strong>pH du sol</strong> : idéal entre 6,0 et 7,0. Sol acide (&lt; 6) → chaulage (1–3 t/ha). Sol alcalin (&gt; 7,5) → soufre agricole ou matière organique.";
        }
        if ($this->contient($msg, ['argile', 'argileux'])) {
            return "<strong>Sol argileux</strong> : bonne rétention mais risque d'asphyxie racinaire. Travaillez-le sec et apportez de la matière organique pour l'alléger.";
        }
        if ($this->contient($msg, ['sable', 'sablonneux'])) {
            return "<strong>Sol sablonneux</strong> : drainage rapide, faible rétention. Apportez du compost (20–30 t/ha/an) et fractionnez les engrais.";
        }
        if ($this->contient($msg, ['engrais', 'azote', 'npk'])) {
            return "<strong>Fertilisation NPK</strong> : basez-vous sur une analyse de sol tous les 3–4 ans. Céréales : N 100–120 kg/ha, P 50 kg/ha, K 60 kg/ha.";
        }
        return "<strong>Santé du sol</strong> : analysez votre sol tous les 3–4 ans (pH, MO, NPK), pratiquez la rotation des cultures et incorporez du compost.";
    }

    private function repondreMeteo(string $msg, string $region, string $safeReg): string
    {
        $aride = in_array($region, ['Sfax', 'Gabès', 'Médenine', 'Tozeur', 'Kébili', 'Gafsa'], true);
        if ($this->contient($msg, ['sirocco', 'chehili'])) {
            return "<strong>Sirocco (Chéhili)</strong> : irriguez la veille, protégez les cultures sensibles et évitez tout traitement phytosanitaire pendant l'épisode.";
        }
        if ($this->contient($msg, ['gel', 'gelée', 'froid'])) {
            return "<strong>Protection contre le gel</strong> : utilisez des voiles P17 sur les cultures sensibles et consultez les alertes sur la page <strong>Météo</strong>.";
        }
        $regTxt = $safeReg !== '' ? " ({$safeReg})" : '';
        return $aride
            ? "Dans votre région aride{$regTxt}, l'été est chaud et sec : privilégiez le paillage et l'irrigation matinale. Consultez aussi la page <strong>Météo</strong>."
            : "Dans votre région{$regTxt}, consultez les prévisions à 7 jours dans <strong>Météo</strong> pour planifier vos semis et traitements.";
    }

    private function repondreRegion(string $region, string $safeReg): string
    {
        $data = [
            'Sidi Bouzid' => "<strong>Sidi Bouzid</strong> : priorités sur le goutte-à-goutte, la lutte contre la mouche blanche sur tomates et la rotation blé/jachère.",
            'Kairouan'    => "<strong>Kairouan</strong> : sol limoneux favorable aux céréales et à l'olivier. Veillez au drainage en hiver et à l'irrigation estivale.",
            'Nabeul'      => "<strong>Nabeul (Cap Bon)</strong> : agrumes, fraises et maraîchage sous serre. Attention au mildiou en automne.",
            'Sfax'        => "<strong>Sfax</strong> : première région oléicole de Tunisie. Focus taille des oliviers et irrigation déficitaire.",
            'Bizerte'     => "<strong>Bizerte</strong> : climat méditerranéen humide idéal pour le maraîchage. Surveillez les maladies fongiques au printemps.",
        ];
        return $data[$region]
            ?? "Votre région <strong>{$safeReg}</strong> a ses spécificités agricoles. Consultez un expert local via <strong>Rendez-vous</strong> ou <strong>Consultations</strong>.";
    }

    private function contient(string $haystack, array $needles): bool
    {
        foreach ($needles as $n) {
            if (mb_strpos($haystack, $n) !== false) {
                return true;
            }
        }
        return false;
    }

    private function jsonResponse(array $data): void
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
