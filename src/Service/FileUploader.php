<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;

/**
 * Upload sécurisé des images :
 *  - le type est vérifié par le validateur (Assert\Image) dans le formulaire ;
 *  - le nom est régénéré (slug + id unique) : le nom choisi par l'utilisateur n'est jamais utilisé tel quel ;
 *  - l'extension vient du contenu réel du fichier (guessExtension), pas du nom envoyé.
 */
class FileUploader
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/public/uploads/plats')]
        private readonly string $targetDirectory,
        private readonly SluggerInterface $slugger,
    ) {
    }

    public function upload(UploadedFile $file): string
    {
        $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeName = $this->slugger->slug($originalName)->lower()->truncate(50);
        $fileName = $safeName.'-'.bin2hex(random_bytes(6)).'.'.($file->guessExtension() ?? 'bin');

        $file->move($this->targetDirectory, $fileName);

        return $fileName;
    }

    public function remove(?string $fileName): void
    {
        if (!$fileName) {
            return;
        }
        // basename() empêche toute tentative de remonter dans l'arborescence (../)
        $path = $this->targetDirectory.'/'.basename($fileName);
        if (is_file($path)) {
            unlink($path);
        }
    }
}
