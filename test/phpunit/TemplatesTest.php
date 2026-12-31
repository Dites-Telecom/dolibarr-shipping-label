<?php
/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

use PHPUnit\Framework\TestCase;

/** Management of templates: state, default, upload, restoration, deletion. */
final class TemplatesTest extends TestCase
{
	private string $shipped;
	private string $upload;
	private ShippingLabelTemplates $templates;

	protected function setUp(): void
	{
		$this->upload = DOL_DATA_ROOT.'/shippinglabel/templates';
		dol_mkdir($this->upload);
		$this->reset();
		// A copy of the shipped directory, to simulate an update of the module
		$this->shipped = sys_get_temp_dir().'/'.uniqid('shipped');
		mkdir($this->shipped);
		foreach (array('DK-22205', 'DK-11208') as $name) {
			copy(dirname(__DIR__, 2).'/templates/'.$name.'.lbx', $this->shipped.'/'.$name.'.lbx');
		}
		$this->templates = $this->manager();
		$this->assertSame(1, $this->templates->activateInitialTemplate());
	}

	protected function tearDown(): void
	{
		global $db;
		dol_delete_dir_recursive($this->shipped);
		$this->reset();
		(new ShippingLabelTemplates($db))->activateInitialTemplate();
	}

	private function reset(): void
	{
		global $conf, $db;
		$db->query('DELETE FROM '.MAIN_DB_PREFIX."document_model WHERE type = 'shippinglabel'");
		foreach (array('SHIPPINGLABEL_ADDON_LBX', 'SHIPPINGLABEL_BY_ROLL', 'SHIPPINGLABEL_ROLL_DEFAULTS') as $name) {
			dolibarr_del_const($db, $name, $conf->entity);
		}
		array_map('unlink', glob($this->upload.'/*'));
	}

	private function manager(): ShippingLabelTemplates
	{
		global $db;
		return new ShippingLabelTemplates($db, $this->shipped);
	}

	private function file(?string $xml = null): string
	{
		return Fixtures::lbx($this->shipped.'/source.tmp', $xml ?? Fixtures::xml());
	}

	private function assertRefused(string $error, callable $operation): void
	{
		try {
			$operation();
			$this->fail('Expected '.$error);
		} catch (ShippingLabelException $e) {
			$this->assertSame($error, $e->getMessage());
		}
	}

	public function testFirstActivation(): void
	{
		$this->assertSame(array('DK-11208', 'DK-22205'), $this->templates->getNames());
		$this->assertSame(array('DK-22205'), $this->templates->getEnabledNames());
		$this->assertSame('DK-22205', $this->templates->getDefault());
	}

	public function testReactivationKeepsChanges(): void
	{
		global $conf, $db;
		$this->templates->store($this->file(), 'DK-22205.lbx', true);
		$this->templates->setDefault('DK-11208');
		$this->templates->disable('DK-22205');
		dolibarr_set_const($db, 'SHIPPINGLABEL_PRINTER', 'Autre', 'chaine', 0, '', $conf->entity);

		unActivateModule('modShippingLabel');
		$conf->setValues($db);	// Otherwise activateModule() believes that the module is still enabled
		$this->assertFalse(isModEnabled('shippinglabel'));
		$this->assertSame(array(), activateModule('modShippingLabel')['errors']);
		$conf->setValues($db);
		$this->assertTrue(isModEnabled('shippinglabel'));

		$this->assertSame(array('DK-11208'), $this->manager()->getEnabledNames());
		$this->assertSame('DK-11208', $this->manager()->getDefault());
		$this->assertSame('modified', $this->manager()->getOrigin('DK-22205'));
		$this->assertSame('Autre', getDolGlobalString('SHIPPINGLABEL_PRINTER'));
		dolibarr_set_const($db, 'SHIPPINGLABEL_PRINTER', 'Brother QL-700', 'chaine', 0, '', $conf->entity);
	}

	public function testEnableAndDisable(): void
	{
		$this->templates->enable('DK-11208');
		$this->templates->enable('DK-11208');
		$this->assertSame(array('DK-11208', 'DK-22205'), $this->templates->getEnabledNames());
		$this->templates->disable('DK-11208');
		$this->assertSame(array('DK-22205'), $this->templates->getEnabledNames());
		$this->assertContains('DK-11208', $this->templates->getNames());
	}

	public function testDefaultIsEnabledAndCannotBeRemoved(): void
	{
		$this->templates->setDefault('DK-11208');
		$this->assertSame('DK-11208', $this->templates->getDefault());
		$this->assertContains('DK-11208', $this->templates->getEnabledNames());
		$this->assertRefused('ShippingLabelErrorIsDefault', fn () => $this->templates->disable('DK-11208'));

		$this->templates->store($this->file(), 'Perso.lbx');
		$this->templates->setDefault('Perso');
		$this->assertRefused('ShippingLabelErrorIsDefault', fn () => $this->templates->delete('Perso'));
		$this->assertContains('Perso', $this->templates->getEnabledNames());
	}

	public function testUpload(): void
	{
		$this->assertSame('DK-11202', $this->templates->store($this->file(), 'DK-11202.lbx'));
		$template = $this->templates->getAll()['DK-11202'];
		$this->assertFalse($template['enabled']);
		$this->assertSame('uploaded', $template['origin']);
		$this->assertSame('62 × 29 mm', $template['file']->getSize());
	}

	public function testReplacementNeedsConfirmationAndKeepsState(): void
	{
		$this->templates->store($this->file(), 'Perso.lbx');
		$this->templates->enable('Perso');
		$before = file_get_contents($this->templates->getPath('Perso'));
		$new = $this->file(Fixtures::xml(array('destinataire', 'reference', 'logo')));

		$this->assertRefused('ShippingLabelErrorExists', fn () => $this->templates->store($new, 'perso.lbx'));
		$this->assertSame($before, file_get_contents($this->templates->getPath('Perso')));

		$this->assertSame('Perso', $this->templates->store($new, 'perso.lbx', true));
		$this->assertSame(file_get_contents($new), file_get_contents($this->templates->getPath('Perso')));
		$this->assertContains('Perso', $this->templates->getEnabledNames());
	}

	public function testInvalidUploadsLeaveNothing(): void
	{
		$file = $this->file();
		$this->assertRefused('ShippingLabelErrorNotLbx', fn () => $this->templates->store($file, 'modele.odt'));
		$this->assertRefused('ShippingLabelErrorNameTooLong', fn () => $this->templates->store($file, str_repeat('a', 51).'.lbx'));
		foreach (array('../x.lbx', 'a/b.lbx', '.lbx', '.cache.lbx', "a\n.lbx", 'é.lbx') as $name) {
			$this->assertRefused('ShippingLabelErrorName', fn () => $this->templates->store($file, $name));
		}
		$missing = $this->file(Fixtures::xml(array('destinataire')));
		$this->assertRefused('ShippingLabelErrorMissingField', fn () => $this->templates->store($missing, 'Perso.lbx'));
		$this->assertSame(array(), glob($this->upload.'/*'));
		$this->assertSame(str_repeat('a', 50), $this->templates->store($this->file(), str_repeat('a', 50).'.lbx'));
		$this->templates->enable(str_repeat('a', 50));
		$this->assertContains(str_repeat('a', 50), $this->templates->getEnabledNames());
	}

	public function testModifiedShippedTemplate(): void
	{
		$original = file_get_contents($this->templates->getPath('DK-22205'));
		$modified = file_get_contents($this->file());
		$this->templates->store($this->shipped.'/source.tmp', 'DK-22205.lbx', true);

		$this->assertSame($modified, file_get_contents($this->templates->getPath('DK-22205')));
		$this->assertSame('modified', $this->templates->getOrigin('DK-22205'));
		$this->assertSame('DK-22205', $this->templates->getDefault());
		$this->assertContains('DK-22205', $this->templates->getEnabledNames());

		// An invalid file does not replace it
		$bad = $this->file(Fixtures::xml(array('reference')));
		$this->assertRefused('ShippingLabelErrorMissingField', fn () => $this->templates->store($bad, 'DK-22205.lbx', true));
		$this->assertSame($modified, file_get_contents($this->templates->getPath('DK-22205')));

		// Nor does an update of the module
		Fixtures::lbx($this->shipped.'/DK-22205.lbx', Fixtures::xml(array('destinataire', 'reference', 'v2')));
		$this->assertSame($modified, file_get_contents($this->manager()->getPath('DK-22205')));
		file_put_contents($this->shipped.'/DK-22205.lbx', $original);

		$this->templates->restore('DK-22205');
		$this->assertSame($original, file_get_contents($this->templates->getPath('DK-22205')));
		$this->assertRefused('ShippingLabelErrorNotModified', fn () => $this->templates->restore('DK-22205'));
	}

	public function testDelete(): void
	{
		$this->assertRefused('ShippingLabelErrorShipped', fn () => $this->templates->delete('DK-11208'));
		$this->templates->store($this->file(), 'Perso.lbx');
		$this->templates->enable('Perso');
		$this->templates->delete('Perso');
		$this->assertNotContains('Perso', $this->templates->getNames());
		$this->assertNotContains('Perso', $this->templates->getEnabledNames());
		$this->assertSame(array(), glob($this->upload.'/*'));
	}

	public function testUnknownNames(): void
	{
		foreach (array('absent', '../class/lbxfile.class', '') as $name) {
			$this->assertRefused('ShippingLabelErrorUnknownTemplate', fn () => $this->templates->getPath($name));
			$this->assertRefused('ShippingLabelErrorUnknownTemplate', fn () => $this->templates->enable($name));
		}
	}

	/** A template for the 62 mm tape or for the 38 x 90 mm labels, enabled */
	private function add(string $name, int $format): void
	{
		$paper = 'width="175.7pt" height="82.2pt" orientation="portrait" autoLength="false" format="'.$format.'"';
		$this->templates->store($this->file(Fixtures::xml(array('destinataire', 'reference'), $paper)), $name.'.lbx', true);
		$this->templates->enable($name);
	}

	public function testRolls(): void
	{
		$this->assertFalse($this->templates->isByRoll());
		$this->assertSame(array(259), array_keys($this->templates->getRolls()), 'only the enabled templates');
		$this->templates->enable('DK-11208');
		$this->add('Perso', 279);
		$this->assertSame(array('DK-22205', 'Perso'), $this->templates->getRolls()[259]['templates']);
		$this->assertSame(array('DK-11208'), $this->templates->getRolls()[272]['templates']);
	}

	public function testDefaultByRoll(): void
	{
		$this->templates->enable('DK-11208');
		$this->add('Perso', 259);
		$this->templates->setByRoll(true);
		$this->templates->setRollDefaults(array(259 => 'Perso', 272 => ''));
		$this->assertSame(array(259 => 'Perso'), $this->manager()->getRollDefaults());
		$this->assertSame('DK-22205', $this->templates->getDefault());

		$this->templates->disable('DK-11208');
		foreach (array(array(259 => 'absent'), array(259 => 'DK-11208'), array(272 => 'DK-11208'), array(259 => 'Perso', 272 => 'DK-22205'), array(1 => 'Perso'), array(259 => array('Perso'))) as $names) {
			$this->assertRefused('ShippingLabelErrorRollDefault', fn () => $this->templates->setRollDefaults($names));
			$this->assertSame(array(259 => 'Perso'), $this->templates->getRollDefaults());
		}

		// The same name, for another roll
		$this->add('Perso', 272);
		$this->assertSame(array(), $this->templates->getRollDefaults());
	}

	public function testDefaultOfARollIsProtected(): void
	{
		$this->add('Perso', 259);
		$this->templates->setRollDefaults(array(259 => 'Perso'));
		$this->templates->setByRoll(true);
		$this->assertRefused('ShippingLabelErrorIsRollDefault', fn () => $this->templates->disable('Perso'));
		$this->assertRefused('ShippingLabelErrorIsRollDefault', fn () => $this->templates->delete('Perso'));
		$this->assertContains('Perso', $this->templates->getEnabledNames());

		$this->templates->setByRoll(false);
		$this->templates->setByRoll(true);
		$this->assertSame(array(259 => 'Perso'), $this->templates->getRollDefaults(), 'kept while the option is off');
		$this->templates->setByRoll(false);
		$this->templates->disable('Perso');
		$this->templates->setByRoll(true);
		$this->assertSame(array(), $this->templates->getRollDefaults());
	}

	public function testNotListedWithShippingNotes(): void
	{
		global $db;
		require_once DOL_DOCUMENT_ROOT.'/core/modules/expedition/modules_expedition.php';
		$models = ModelePdfExpedition::liste_modeles($db);
		$this->assertArrayHasKey('espadon', $models);
		$this->assertArrayNotHasKey('DK-22205', $models);
	}
}
