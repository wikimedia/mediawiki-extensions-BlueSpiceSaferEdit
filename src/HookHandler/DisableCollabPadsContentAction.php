<?php

namespace BlueSpice\SaferEdit\HookHandler;

use BlueSpice\Discovery\ITemplateDataProvider;
use MediaWiki\Extension\CollabPads\Hook\CollabPadsAfterAddContentActionHook;
use MediaWiki\Title\Title;
use Wikimedia\Rdbms\LoadBalancer;

class DisableCollabPadsContentAction implements CollabPadsAfterAddContentActionHook {

	/**
	 * @param LoadBalancer $loadBalancer
	 */
	public function __construct(
		private readonly LoadBalancer $loadBalancer
	) {
	}

	/**
	 * @param Title $title
	 * @param ITemplateDataProvider $registry
	 */
	public function onCollabPadsAfterAddContentAction( Title $title, ITemplateDataProvider $registry ): void {
		if ( $this->hasSaferEditSession( $title ) ) {
			// Disable collabpad action during VE
			$registry->unregister( 'panel/edit', 'ca-collabpad' );
		}
	}

	/**
	 * Stale sessions are removed by KeepAliveWatcher, so any existing entry means an active edit
	 *
	 * @param Title $title
	 * @return bool
	 */
	protected function hasSaferEditSession( $title ): bool {
		$dbr = $this->loadBalancer->getConnection( DB_REPLICA );
		$res = $dbr->newSelectQueryBuilder()
			->table( 'bs_saferedit' )
			->fields( 'se_id' )
			->where( [
				'se_page_title' => $title->getDBkey(),
				'se_page_namespace' => $title->getNamespace(),
			] )
			->caller( __METHOD__ )
			->fetchRowCount();

		return $res > 0;
	}
}
