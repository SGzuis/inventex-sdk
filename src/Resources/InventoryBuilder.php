<?php

declare(strict_types=1);

namespace Bootstech\InventexSdk\Resources;

use Bootstech\InventexSdk\Http\ApiResponse;
use Bootstech\InventexSdk\Http\Connector;
use Bootstech\InventexSdk\Support\Payload;

/**
 * Builder fluente para criar um inventário:
 *
 *   $client->inventories()->create()
 *       ->name('Inventário Loja Centro')
 *       ->date('2026-08-01')
 *       ->countingNumber(1)
 *       ->showBalance()
 *       ->item('A1', '7891000000001', '10')
 *       ->send();
 */
final class InventoryBuilder
{
    /** @var array<string, mixed> */
    private $payload = [];

    /** @var Connector */
    private $connector;

    public function __construct(Connector $connector)
    {
        $this->connector = $connector;
    }

    public function name(string $name): self
    {
        $this->payload['name'] = $name;

        return $this;
    }

    public function description(string $description): self
    {
        $this->payload['description'] = $description;

        return $this;
    }

    /**
     * Agrupa inventários da mesma operação: inventários com o mesmo nome de
     * grupo podem gerar relatório consolidado. Salvo sem espaços nas pontas.
     */
    public function groupName(string $groupName): self
    {
        $this->payload['group_name'] = $groupName;

        return $this;
    }

    /**
     * @param  array<string, string>  $location  Chaves do `location_config` do workspace => valor
     */
    public function location(array $location): self
    {
        $this->payload['location'] = $location;

        return $this;
    }

    public function date(string $date): self
    {
        $this->payload['date'] = $date;

        return $this;
    }

    public function countType(string $countType): self
    {
        $this->payload['count_type'] = $countType;

        return $this;
    }

    public function countingNumber(int $countingNumber): self
    {
        $this->payload['counting_number'] = $countingNumber;

        return $this;
    }

    public function showBalance(bool $enabled = true): self
    {
        $this->payload['show_balance'] = $enabled;

        return $this;
    }

    /**
     * Padrão do sistema (desligado): item que bateu com a contagem anterior
     * não volta a ser pedido nas próximas rodadas. Ligue para forçar
     * recontagem de tudo, mesmo o que já bateu.
     */
    public function requireFullRecount(bool $enabled = true): self
    {
        $this->payload['require_full_recount'] = $enabled;

        return $this;
    }

    public function secondTotalCount(bool $enabled = true): self
    {
        $this->payload['second_total_count'] = $enabled;

        return $this;
    }

    public function allowMultipleUsersPerPosition(bool $enabled = true): self
    {
        $this->payload['allow_multiple_users_per_position'] = $enabled;

        return $this;
    }

    public function interruptRevertsPosition(bool $enabled = true): self
    {
        $this->payload['interrupt_reverts_position'] = $enabled;

        return $this;
    }

    /**
     * Contagem unitária: cada leitura vale 1 unidade (ex.: chassi de
     * veículo). Exige a feature `unit_counting` no workspace — sem ela a API
     * responde 422 (ValidationException).
     */
    public function unitCounting(bool $enabled = true): self
    {
        $this->payload['settings']['unit_counting'] = ['enabled' => $enabled];

        return $this;
    }

    /**
     * Controle monetário: $valueField é o nome da variação usada como valor
     * monetário base do item (obrigatório quando ligado).
     */
    public function monetaryControl(string $valueField): self
    {
        $this->payload['settings']['monetary_control'] = [
            'enabled' => true,
            'params' => ['value_field' => $valueField],
        ];

        return $this;
    }

    public function qualityEnabled(bool $enabled = true): self
    {
        $this->payload['quality_enabled'] = $enabled;

        return $this;
    }

    public function qualityRequiresPhoto(bool $enabled = true): self
    {
        $this->payload['quality_requires_photo'] = $enabled;

        return $this;
    }

    /**
     * @param  list<string>  $types  Tipos de avaria aceitos na bipagem (máx. 100 caracteres cada)
     */
    public function qualityTypes(array $types): self
    {
        $this->payload['quality_types'] = array_values($types);

        return $this;
    }

    /**
     * @param  list<array{name: string, type: string, validate_item: bool}>  $variations
     */
    public function variations(array $variations): self
    {
        $this->payload['variations'] = $variations;

        return $this;
    }

    /**
     * Adiciona vários itens de uma vez (array já pronto) — combina com
     * item(), pode ser chamado antes ou depois dele sem sobrescrever o que
     * já foi adicionado.
     *
     * @param  list<array<string, mixed>>  $items
     */
    public function addMany(array $items): self
    {
        $this->payload['items'] = array_merge(isset($this->payload['items']) ? $this->payload['items'] : [], Payload::withNumericQuantities($items));

        return $this;
    }

    /**
     * Adiciona um item individualmente — alternativa a montar o array inteiro
     * via addMany() quando os itens são conhecidos aos poucos.
     *
     * @param  int|float|string|null  $quantity  enviado como número; decimal com ponto (7.5)
     */
    public function item(string $position, ?string $product = null, $quantity = null, ?array $variations = null): self
    {
        if (!isset($this->payload['items'])) {
            $this->payload['items'] = [];
        }

        $this->payload['items'][] = Payload::withNumericQuantity(Payload::withoutNulls([
            'position' => $position,
            'product' => $product,
            'product_quantity' => $quantity,
            'variations' => $variations,
        ]));

        return $this;
    }

    public function send(): ApiResponse
    {
        return $this->connector->post('inventories', $this->payload);
    }
}
