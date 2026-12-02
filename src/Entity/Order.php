<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\OrderStatus;
use App\Repository\OrderRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: OrderRepository::class)]
#[ORM\Table(name: 'customer_order')]
#[ORM\Index(name: 'idx_order_user_created', columns: ['user_id', 'created_at'])]
#[ORM\Index(name: 'idx_order_status', columns: ['status'])]
#[ORM\HasLifecycleCallbacks]
class Order
{
    private const ALPHABET_REFERENCE = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    private Uuid $id;

    #[ORM\Column(length: 20, unique: true)]
    private string $reference;

    #[ORM\Column(length: 32, enumType: OrderStatus::class)]
    private OrderStatus $status = OrderStatus::Cart;

    #[ORM\Embedded(class: PostalAddress::class, columnPrefix: 'shipping_')]
    #[Assert\Valid]
    private PostalAddress $shippingAddress;

    #[ORM\Column(options: ['unsigned' => true])]
    private int $subtotalInCents = 0;

    #[ORM\Column(options: ['unsigned' => true, 'default' => 0])]
    private int $shippingCostInCents;

    #[ORM\Column(options: ['unsigned' => true])]
    private int $totalInCents;

    #[ORM\Column(length: 255, nullable: true, unique: true)]
    private ?string $paymentReference = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $paidAt = null;

    /** @var Collection<int, OrderItem> */
    #[ORM\OneToMany(targetEntity: OrderItem::class, mappedBy: 'order', cascade: ['persist'])]
    private Collection $items;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
        private readonly User $user,
        PostalAddress $shippingAddress,
        int $shippingCostInCents = 0,
        ?string $reference = null,
    ) {
        $this->id = Uuid::v7();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = $this->createdAt;
        $this->shippingAddress = $shippingAddress;
        $this->shippingCostInCents = $shippingCostInCents;
        $this->totalInCents = $shippingCostInCents;
        $this->reference = $reference ?? self::genererReference($this->createdAt);
        $this->items = new ArrayCollection();
    }

    /**
     * Format CMD-AAAAMMJJ-XXXXXX (6 caractères base32 aléatoires).
     * En cas de collision (contrainte d'unicité), le service appelant retente avec une autre référence.
     */
    public static function genererReference(\DateTimeImmutable $date): string
    {
        $suffixe = '';
        for ($i = 0; $i < 6; ++$i) {
            $suffixe .= self::ALPHABET_REFERENCE[random_int(0, 31)];
        }

        return \sprintf('CMD-%s-%s', $date->format('Ymd'), $suffixe);
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getStatus(): OrderStatus
    {
        return $this->status;
    }

    /**
     * @internal Réservé au marking store du workflow order_process : ne jamais l'appeler directement.
     *
     * @param array<string, mixed> $context
     */
    public function setStatus(OrderStatus $status, array $context = []): void
    {
        $this->status = $status;
    }

    public function getShippingAddress(): PostalAddress
    {
        return $this->shippingAddress;
    }

    public function getSubtotalInCents(): int
    {
        return $this->subtotalInCents;
    }

    public function getShippingCostInCents(): int
    {
        return $this->shippingCostInCents;
    }

    public function getTotalInCents(): int
    {
        return $this->totalInCents;
    }

    public function getPaymentReference(): ?string
    {
        return $this->paymentReference;
    }

    public function getPaidAt(): ?\DateTimeImmutable
    {
        return $this->paidAt;
    }

    /**
     * @return Collection<int, OrderItem>
     */
    public function getItems(): Collection
    {
        return $this->items;
    }

    /**
     * Ajoute une ligne et recalcule les totaux (seul endroit où ils sont calculés).
     * Appelée par OrderItem::fromProduct().
     */
    public function addItem(OrderItem $item): void
    {
        if (OrderStatus::Cart !== $this->status) {
            throw new \LogicException("Les lignes ne peuvent être ajoutées qu'à une commande à l'état « cart ».");
        }
        if ($item->getOrder() !== $this) {
            throw new \LogicException('Cette ligne appartient à une autre commande.');
        }
        if ($this->items->contains($item)) {
            return;
        }
        $produit = $item->getProduct();
        foreach ($this->items as $existant) {
            if (null !== $produit && $existant->getProduct()?->getId()->equals($produit->getId())) {
                throw new \LogicException('Ce produit figure déjà dans la commande.');
            }
        }

        $this->items->add($item);
        $this->subtotalInCents += $item->getLineTotalInCents();
        $this->totalInCents = $this->subtotalInCents + $this->shippingCostInCents;
    }

    /**
     * Enregistre le paiement (une seule fois) ; appelée par l'abonné de completed.pay.
     */
    public function markAsPaid(string $reference, \DateTimeImmutable $at): void
    {
        if (null !== $this->paymentReference || null !== $this->paidAt) {
            throw new \LogicException('Cette commande est déjà marquée comme payée.');
        }

        $this->paymentReference = $reference;
        $this->paidAt = $at;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    #[ORM\PreUpdate]
    public function touchUpdatedAt(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }
}
