<?php

declare(strict_types=1);

namespace App\DataFixtures;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Génère des images de substitution (GD) pour les produits de démonstration.
 *
 * Les fichiers portent le préfixe {@see self::PREFIXE} : seuls ces fichiers sont supprimés
 * par {@see self::purger()}, jamais les images téléversées via l'administration.
 */
final class DemoImageGenerator
{
    public const PREFIXE = 'demo-';

    private const TAILLE_BASE = 200;
    private const ECHELLE = 4; // 200 px x 4 = image finale de 800 x 800 px
    private const POLICE = 3;  // police GD intégrée (6 x 13 px)
    private const LARGEUR_LIGNE = 30;

    public function __construct(
        #[Autowire('%kernel.project_dir%/public/uploads/products')]
        private readonly string $repertoire,
    ) {
    }

    /**
     * Supprime les anciennes images générées (préfixe « demo- » uniquement).
     */
    public function purger(): int
    {
        $supprimes = 0;
        foreach (glob($this->repertoire.'/'.self::PREFIXE.'*.png') ?: [] as $fichier) {
            if (@unlink($fichier)) {
                ++$supprimes;
            }
        }

        return $supprimes;
    }

    /**
     * Crée une image 800 x 800 PNG et retourne son nom de fichier (unique).
     *
     * @param string $couleur couleur de fond au format hexadécimal « RRGGBB »
     */
    public function generer(string $titre, string $sousTitre, string $couleur, string $slug): string
    {
        (new Filesystem())->mkdir($this->repertoire);

        $petite = imagecreatetruecolor(self::TAILLE_BASE, self::TAILLE_BASE);
        [$r, $v, $b] = array_map('hexdec', str_split($couleur, 2));
        imagefill($petite, 0, 0, imagecolorallocate($petite, (int) $r, (int) $v, (int) $b));
        $blanc = imagecolorallocate($petite, 255, 255, 255);
        $clair = imagecolorallocate($petite, 235, 235, 235);
        imagerectangle($petite, 6, 6, self::TAILLE_BASE - 7, self::TAILLE_BASE - 7, $blanc);

        imagestring($petite, self::POLICE, 14, 16, $this->latin1($sousTitre), $clair);

        $y = 70;
        foreach (explode("\n", wordwrap($titre, self::LARGEUR_LIGNE, "\n", true)) as $ligne) {
            imagestring($petite, self::POLICE, 14, $y, $this->latin1($ligne), $blanc);
            $y += 16;
        }

        $taille = self::TAILLE_BASE * self::ECHELLE;
        $finale = imagecreatetruecolor($taille, $taille);
        imagecopyresized($finale, $petite, 0, 0, 0, 0, $taille, $taille, self::TAILLE_BASE, self::TAILLE_BASE);

        $nom = \sprintf('%s%s-%s.png', self::PREFIXE, bin2hex(random_bytes(4)), $slug);
        imagepng($finale, $this->repertoire.'/'.$nom);

        return $nom;
    }

    /** La police GD intégrée ne gère que l'ISO-8859-1. */
    private function latin1(string $texte): string
    {
        return mb_convert_encoding(str_replace('♭', 'b', $texte), 'ISO-8859-1', 'UTF-8');
    }
}
