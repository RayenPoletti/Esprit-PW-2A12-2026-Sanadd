<?php

final class MediaPublication
{
    public const MAX_OCTETS = 2 * 1024 * 1024;
    public const TYPES = ['texte' => 'Texte', 'vocal' => 'Vocal', 'photo' => 'Photo'];

    private const FORMATS = [
        'photo' => [
            'image/jpeg' => 'image/jpeg', 'image/png' => 'image/png', 'image/webp' => 'image/webp',
        ],
        'vocal' => [
            'audio/mpeg' => 'audio/mpeg', 'audio/mp4' => 'audio/mp4', 'video/mp4' => 'audio/mp4',
            'audio/wav' => 'audio/wav', 'audio/x-wav' => 'audio/wav', 'audio/x-m4a' => 'audio/mp4',
            'audio/ogg' => 'audio/ogg', 'application/ogg' => 'audio/ogg',
            'audio/webm' => 'audio/webm', 'video/webm' => 'audio/webm',
        ],
    ];

    /** Retourne le MIME normalisé et les octets, ou une erreur de validation. */
    public static function lire(string $type, array $fichier): array|string
    {
        $erreur = $fichier['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($erreur === UPLOAD_ERR_NO_FILE) {
            return $type === 'photo' ? 'Sélectionnez une photo.' : 'Enregistrez ou sélectionnez un fichier audio.';
        }
        if (in_array($erreur, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            return 'Le fichier ne doit pas dépasser 2 Mo.';
        }
        if ($erreur !== UPLOAD_ERR_OK || !is_string($fichier['tmp_name'] ?? null) || !is_uploaded_file($fichier['tmp_name'])) {
            return 'Le transfert du fichier a échoué. Sélectionnez-le à nouveau.';
        }
        $chemin = $fichier['tmp_name'];
        $taille = filesize($chemin);
        if (!$taille || $taille > self::MAX_OCTETS) {
            return 'Choisissez un fichier de 2 Mo maximum contenant des données.';
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($chemin);
        $mimeNormalise = self::FORMATS[$type][$mime] ?? null;
        if (!$mimeNormalise) {
            return $type === 'photo' ? 'Choisissez une photo JPEG, PNG ou WebP.' : 'Choisissez un fichier MP3, M4A, WAV, OGG ou WebM.';
        }

        if ($type === 'photo') {
            $dimensions = @getimagesize($chemin);
            if (!$dimensions || $dimensions['mime'] !== $mimeNormalise || $dimensions[0] * $dimensions[1] > 24000000) {
                return 'Choisissez une photo valide de 24 mégapixels maximum.';
            }
        }
        $donnees = file_get_contents($chemin);
        return $donnees === false ? 'Lecture du fichier impossible.' : ['mime' => $mimeNormalise, 'donnees' => $donnees];
    }
}
