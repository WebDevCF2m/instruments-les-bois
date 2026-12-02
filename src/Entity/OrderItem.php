<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\OrderItemRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Ligne de commande : archive immuable (snapshot du produit au moment de l'achat).
 */
#[ORM\Entity(repositoryClass: OrderItemRepository::class, readOnly: true)]
#[ORM\UniqueConstraint(name: 'uniq_order_item_order_product', columns: ['order_id', 'product_id'])]
class OrderItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(options: ['unsigned' => true])]
    private ?int $id = null;

    private function __construct(
        #[ORM\ManyToOne(inversedBy: 'items')]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private readonly Order $order,
        /** Lien de traçabilité uniquement (stock, statistiques), jamais utilisé pour l'affichage. */
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
        private readonly ?Product $product,
        #[ORM\Column(length: 255)]
        private readonly string $productName,
        #[ORM\Column(length: 255, nullable: true)]
        private readonly ?string $productImage,
        #[ORM\Column(options: ['unsigned' => true])]
        private readonly int $unitPriceInCents,
        #[ORM\Column(options: ['unsigned' => true])]
        private readonly int $quantity,
    ) {
    }

    /**
     * Crée la ligne (snapshot nom, image, prix) et la rattache à la commande.
     */
    public static function fromProduct(Order $order, Product $product, int $quantity): self
    {
        if ($quantity < 1) {
            throw new \InvalidArgumentException('La quantité doit être supérieure ou égale à 1.');
        }

        $item = new self(
            $order,
            $product,
            $product->getName(),
            $product->getImageFilename(),
            $product->getPriceInCents(),
            $quantity,
        );
        $order->addItem($item);

        return $item;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOrder(): Order
    {
        return $this->order;
    }

    public function getProduct(): ?Product
    {
        return $this->product;
    }

    public function getProductName(): string
    {
        return $this->productName;
    }

    public function getProductImage(): ?string
    {
        return $this->productImage;
    }

    public function getUnitPriceInCents(): int
    {
        return $this->unitPriceInCents;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function getLineTotalInCents(): int
    {
        return $this->unitPriceInCents * $this->quantity;
    }
}
