<?php
/**
 * Controllers/WebAuthn.php — outils pour les passkeys (Face ID, Touch ID, Windows Hello, empreinte Android).
 * Module commun (sécurité). Aucune bibliothèque externe : uniquement l'extension OpenSSL de PHP.
 *
 * Principe (norme W3C WebAuthn) :
 *   - à l'enregistrement, l'appareil crée une paire de clés ; il garde la clé PRIVÉE (protégée par le visage ou le doigt)
 *     et nous envoie la clé PUBLIQUE, que l'on stocke dans la table passkey ;
 *   - à la connexion, l'appareil signe un « défi » aléatoire envoyé par le serveur ; on vérifie la signature
 *     avec la clé publique. Aucune donnée biométrique ne quitte jamais l'appareil.
 */
final class WebAuthn
{
    public const DUREE_DEFI = 300; // un défi est valable 5 minutes

    // ------------------------------------------------------------------ Base64 « URL » (format utilisé par WebAuthn)
    public static function b64urlEncode(string $binaire): string
    {
        return rtrim(strtr(base64_encode($binaire), '+/', '-_'), '=');
    }

    public static function b64urlDecode(string $texte): string
    {
        $texte = strtr($texte, '-_', '+/');
        $reste = strlen($texte) % 4;
        if ($reste) {
            $texte .= str_repeat('=', 4 - $reste);
        }
        $binaire = base64_decode($texte, true);
        if ($binaire === false) {
            throw new InvalidArgumentException('Donnée base64url invalide.');
        }
        return $binaire;
    }

    // ------------------------------------------------------------------ Identité du site
    /** Nom de domaine du site, sans le port (ex. : « localhost »). C'est l'identifiant « rpId » des passkeys. */
    public static function rpId(): string
    {
        $hote = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        if (!preg_match('/^[A-Za-z0-9.-]+(:\d+)?$/', $hote)) {
            return 'localhost';
        }
        return strtolower(explode(':', $hote)[0]);
    }

    /** Origine attendue dans les réponses du navigateur (schéma + hôte + port). */
    public static function origine(): string
    {
        return (estHttps() ? 'https' : 'http') . '://' . strtolower((string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
    }

    // ------------------------------------------------------------------ Défis (challenges) à usage unique
    public static function nouveauDefi(string $usage): string
    {
        $defi = random_bytes(32);
        $_SESSION['webauthn'][$usage] = ['defi' => self::b64urlEncode($defi), 'expire' => time() + self::DUREE_DEFI];
        return self::b64urlEncode($defi);
    }

    /** Renvoie le défi en attente (binaire) puis l'efface : il ne peut servir qu'une fois. */
    public static function prendreDefi(string $usage): string
    {
        $d = $_SESSION['webauthn'][$usage] ?? null;
        unset($_SESSION['webauthn'][$usage]);
        if (!$d || $d['expire'] < time()) {
            throw new RuntimeException('Délai dépassé : recommencez.');
        }
        return self::b64urlDecode($d['defi']);
    }

    // ------------------------------------------------------------------ Vérifications communes
    /**
     * Contrôle clientDataJSON (type d'opération, défi, origine) et renvoie son empreinte SHA-256.
     */
    public static function verifierClientData(string $clientDataJson, string $typeAttendu, string $defi): string
    {
        $cd = json_decode($clientDataJson, true);
        if (!is_array($cd) || ($cd['type'] ?? '') !== $typeAttendu) {
            throw new RuntimeException('Type d’opération inattendu.');
        }
        if (!hash_equals(self::b64urlEncode($defi), (string) ($cd['challenge'] ?? ''))) {
            throw new RuntimeException('Défi incorrect (rejeu ou délai dépassé).');
        }
        if (!hash_equals(self::origine(), (string) ($cd['origin'] ?? ''))) {
            throw new RuntimeException('Origine refusée.');
        }
        return hash('sha256', $clientDataJson, true);
    }

    /**
     * Découpe authenticatorData : empreinte du rpId, indicateurs (présence, vérification biométrique), compteur
     * et, à l'enregistrement, l'identifiant et la clé publique de la passkey.
     */
    public static function lireAuthData(string $ad): array
    {
        if (strlen($ad) < 37) {
            throw new RuntimeException('authenticatorData trop court.');
        }
        if (!hash_equals(hash('sha256', self::rpId(), true), substr($ad, 0, 32))) {
            throw new RuntimeException('Cette passkey appartient à un autre site.');
        }
        $flags = ord($ad[32]);
        $r = [
            'presence'     => (bool) ($flags & 0x01), // UP : l'utilisateur a touché / regardé l'appareil
            'verification' => (bool) ($flags & 0x04), // UV : visage, empreinte ou code de l'appareil vérifié
            'compteur'     => unpack('N', substr($ad, 33, 4))[1],
        ];
        if ($flags & 0x40) { // AT : données de la nouvelle clé présentes
            $long = unpack('n', substr($ad, 53, 2))[1];
            $r['credentialId'] = substr($ad, 55, $long);
            $pos = 55 + $long;
            $r['cleCose'] = self::cbor($ad, $pos);
        }
        if (!$r['presence'] || !$r['verification']) {
            throw new RuntimeException('Vérification biométrique (ou code de l’appareil) obligatoire.');
        }
        return $r;
    }

    // ------------------------------------------------------------------ Décodage CBOR (format binaire compact)
    /** Lit une valeur CBOR à partir de $pos (avancé jusqu'à la fin de la valeur). */
    public static function cbor(string $d, int &$pos = 0): mixed
    {
        if ($pos >= strlen($d)) {
            throw new RuntimeException('CBOR tronqué.');
        }
        $octet = ord($d[$pos++]);
        $type = $octet >> 5;
        $info = $octet & 0x1f;
        if ($type === 7) {
            return match ($info) {
                20 => false, 21 => true, 22, 23 => null,
                default => throw new RuntimeException('Valeur CBOR non gérée.'),
            };
        }
        $n = self::cborLongueur($d, $pos, $info);
        switch ($type) {
            case 0: return $n;                 // entier positif
            case 1: return -1 - $n;            // entier négatif
            case 2:                            // octets
            case 3:                            // texte
                $v = substr($d, $pos, $n);
                if (strlen($v) !== $n) {
                    throw new RuntimeException('CBOR tronqué.');
                }
                $pos += $n;
                return $v;
            case 4:                            // tableau
                $t = [];
                for ($i = 0; $i < $n; $i++) {
                    $t[] = self::cbor($d, $pos);
                }
                return $t;
            case 5:                            // dictionnaire
                $m = [];
                for ($i = 0; $i < $n; $i++) {
                    $cle = self::cbor($d, $pos);
                    $m[$cle] = self::cbor($d, $pos);
                }
                return $m;
            default:                           // 6 : étiquette, on lit la valeur étiquetée
                return self::cbor($d, $pos);
        }
    }

    private static function cborLongueur(string $d, int &$pos, int $info): int
    {
        if ($info < 24) {
            return $info;
        }
        $octets = [24 => 1, 25 => 2, 26 => 4, 27 => 8][$info] ?? throw new RuntimeException('Longueur CBOR non gérée.');
        $v = 0;
        for ($i = 0; $i < $octets; $i++) {
            $v = ($v << 8) | ord($d[$pos++] ?? "\0");
        }
        return $v;
    }

    // ------------------------------------------------------------------ Clé publique COSE → PEM (lisible par OpenSSL)
    public static function coseVersPem(array $cose): string
    {
        $kty = $cose[1] ?? null;
        $alg = $cose[3] ?? null;
        if ($kty === 2 && $alg === -7 && ($cose[-1] ?? null) === 1) {
            // ES256 : courbe P-256, point non compressé 04 || X || Y
            $x = $cose[-2] ?? '';
            $y = $cose[-3] ?? '';
            if (strlen($x) !== 32 || strlen($y) !== 32) {
                throw new RuntimeException('Clé EC invalide.');
            }
            $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . "\x04" . $x . $y;
        } elseif ($kty === 3 && $alg === -257) {
            // RS256 (Windows Hello sur certains PC)
            $cleRsa = self::derSequence(self::derEntier($cose[-1] ?? '') . self::derEntier($cose[-2] ?? ''));
            $algo = self::derSequence(hex2bin('06092a864886f70d010101') . "\x05\x00");
            $der = self::derSequence($algo . "\x03" . self::derLongueur(strlen($cleRsa) + 1) . "\x00" . $cleRsa);
        } else {
            throw new RuntimeException('Type de clé non pris en charge.');
        }
        return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
    }

    private static function derLongueur(int $n): string
    {
        if ($n < 128) {
            return chr($n);
        }
        $octets = ltrim(pack('N', $n), "\0");
        return chr(0x80 | strlen($octets)) . $octets;
    }

    private static function derSequence(string $contenu): string
    {
        return "\x30" . self::derLongueur(strlen($contenu)) . $contenu;
    }

    private static function derEntier(string $octets): string
    {
        $octets = ltrim($octets, "\0");
        if ($octets === '' || (ord($octets[0]) & 0x80)) {
            $octets = "\0" . $octets;
        }
        return "\x02" . self::derLongueur(strlen($octets)) . $octets;
    }

    /** Vérifie la signature de l'appareil : authenticatorData || SHA-256(clientDataJSON). */
    public static function verifierSignature(string $authData, string $hashClientData, string $signature, string $pem): bool
    {
        return openssl_verify($authData . $hashClientData, $signature, $pem, OPENSSL_ALGO_SHA256) === 1;
    }
}
