<?php
use Bitrix\Crm\CompanyTable;
use Bitrix\Crm\DealTable;
use Bitrix\Crm\StatusTable;
use Bitrix\Main\ORM\Fields\Relations\Reference;
use Bitrix\Main\ORM\Query\Join;


class EventHandler{

	/**
	 * Событие регистрируется при установке модуля
	 * @param mixed $arFields
	 * @return void
	 */
	public static function UpdateDeal($arFields) : void
	{
		$deal = DealTable::getList([
			'filter' => ['=ID' => $arFields['ID']],
			'select' => [
				'COMPANY_ID',
				'INDUSTRY' => 'COMPANY.INDUSTRY',
				'DEAL_TYPE_WORK' => 'TYPE_WORK.VALUE'
			],
			'runtime' => [
				new Reference(
					'COMPANY',
					CompanyTable::class,
					Join::on('this.COMPANY_ID', 'ref.ID')
				),
				new Reference(
					'TYPE_WORK',
					\Bm\Models\UserFieldEnumTable::class, // кастомный датаманаджер для enum значений 
					Join::on('this.UF_CRM_6751CEF7A8410', 'ref.ID')
				),
			]
		])->fetch();

		if (
			$deal 
			&& $deal['COMPANY_ID'] 
			&& empty($deal['INDUSTRY']) 
			&& !empty($deal['DEAL_TYPE_WORK'])
		) {
			// запрос не включен в DealTable::getList - т.к. экологичнее подтягивать значение только в нужных случаях
			$status = StatusTable::getList([
				'filter' => [
					'=ENTITY_ID' => 'INDUSTRY',
					'=NAME' => $deal['DEAL_TYPE_WORK']
				],
				'select' => ['STATUS_ID']
			])->fetch();

			if ($status) {
				$industryId = $status['STATUS_ID'];
				$companyId = $deal['COMPANY_ID'];

				// обновляем через API, чтобы сработали события/роботы
				$crmCompany = new \CCrmCompany(false);
				$result = $crmCompany->Update($companyId, [
					'INDUSTRY' => $industryId
				], true, true, ['DISABLE_USER_FIELD_CHECK' => true]);

				if ($result) {
					Log::logMessage("INDUSTRY обновлён на: {$industryId}");
				} else {
					global $APPLICATION;
					Log::logMessage("Ошибка: " . $APPLICATION->GetException()->GetString());
				}
			}
		}
	}
}