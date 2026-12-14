<?php

declare(strict_types=1);

namespace Loyaltylion\Core\Setup\Patch\Data;

use Magento\Customer\Model\Customer;
use Magento\Customer\Setup\CustomerSetupFactory;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Setup\Patch\PatchRevertableInterface;

/**
 * Adds the `loyaltylion_tags` customer attribute, where the merchant keeps a
 * customer's tags for LoyaltyLion as one comma-separated text. The admin, the
 * customer grid, the REST API and an import can all set it.
 */
class AddLoyaltyTagsCustomerAttribute implements DataPatchInterface, PatchRevertableInterface
{
    public const ATTRIBUTE_CODE = 'loyaltylion_tags';

    public function __construct(
        private readonly ModuleDataSetupInterface $moduleDataSetup,
        private readonly CustomerSetupFactory $customerSetupFactory
    ) {
    }

    public function apply(): self
    {
        $customerSetup = $this->customerSetupFactory->create(['setup' => $this->moduleDataSetup]);

        if ($customerSetup->getAttributeId(Customer::ENTITY, self::ATTRIBUTE_CODE)) {
            return $this;
        }

        // A text value, so a long list isn't cut at 255 characters. The input
        // stays `text`, the one the customer grid's inline editor accepts.
        $customerSetup->addAttribute(
            Customer::ENTITY,
            self::ATTRIBUTE_CODE,
            [
                'type' => 'text',
                'label' => 'LoyaltyLion tags',
                'input' => 'text',
                'note' => 'Separate tags with commas',
                'required' => false,
                'visible' => true,
                'user_defined' => true,
                'system' => false,
                'position' => 1010,
                'sort_order' => 1010,
                'is_used_in_grid' => true,
                'is_visible_in_grid' => true,
                'is_filterable_in_grid' => true,
                'is_searchable_in_grid' => true,
            ]
        );

        $entityType = $customerSetup->getEavConfig()->getEntityType(Customer::ENTITY);
        $attributeSetId = (int) $entityType->getDefaultAttributeSetId();
        $attributeGroupId = (int) $customerSetup->getDefaultAttributeGroupId(
            Customer::ENTITY,
            $attributeSetId
        );

        $attribute = $customerSetup->getEavConfig()->getAttribute(Customer::ENTITY, self::ATTRIBUTE_CODE);
        $attribute->addData([
            'attribute_set_id' => $attributeSetId,
            'attribute_group_id' => $attributeGroupId,
            'used_in_forms' => ['adminhtml_customer'],
        ]);
        $attribute->save();

        // Adobe Commerce's customer segments read only attributes marked for
        // them, and Open Source has no such column
        $connection = $this->moduleDataSetup->getConnection();
        $table = $this->moduleDataSetup->getTable('customer_eav_attribute');
        if ($connection->tableColumnExists($table, 'is_used_for_customer_segment')) {
            $connection->update(
                $table,
                ['is_used_for_customer_segment' => 1],
                ['attribute_id = ?' => (int) $attribute->getId()]
            );
        }

        return $this;
    }

    /**
     * Removes the attribute when the module is uninstalled. Each customer's
     * value goes with it.
     */
    public function revert(): void
    {
        $this->customerSetupFactory->create(['setup' => $this->moduleDataSetup])
            ->removeAttribute(Customer::ENTITY, self::ATTRIBUTE_CODE);
    }

    public static function getDependencies(): array
    {
        return [];
    }

    public function getAliases(): array
    {
        return [];
    }
}
