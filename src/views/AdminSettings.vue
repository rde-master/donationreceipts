<template>
	<div>
		<NcSettingsSection name="Spendenbescheinigungen"
			description="Nur Mitglieder dieser Gruppe sehen die App und dürfen Spender, Bescheinigungen und die Vereinseinstellungen bearbeiten. Ohne gewählte Gruppe hat niemand Zugriff.">
			<NcSettingsSelectGroup v-model="groups"
				label="Berechtigte Gruppe"
				placeholder="Gruppe wählen"
				@update:model-value="save" />
		</NcSettingsSection>

		<NcSettingsSection name="MCP-Schnittstelle für KI-Assistenten"
			description="Erlaubt KI-Assistenten wie Claude Code, die Daten der App zu lesen sowie neue mögliche Sponsoren und Vorlagen für Anschreiben anzulegen – im Namen des jeweiligen Nutzers und nur für Mitglieder der berechtigten Gruppe.">
			<NcCheckboxRadioSwitch :model-value="mcp.enabled"
				type="switch"
				:loading="savingMcp"
				@update:model-value="saveMcp">
				MCP-Schnittstelle einschalten
			</NcCheckboxRadioSwitch>
			<NcNoteCard type="warning">
				Über die Schnittstelle gelangen Namen, Anschriften und Spendenbeträge zum Anbieter des
				KI-Assistenten. Das ist eine Auftragsverarbeitung – bitte vorher im Verein klären.
			</NcNoteCard>
			<template v-if="mcp.enabled">
				<p>Adresse der Schnittstelle:</p>
				<div class="dr-mcp-url">
					<code>{{ mcp.url }}</code>
					<NcButton variant="tertiary" @click="copy(mcp.url)">
						Kopieren
					</NcButton>
				</div>
				<p>So verbindet sich ein Gruppenmitglied:</p>
				<ol class="dr-mcp-steps">
					<li>
						In Nextcloud unter <em>Persönliche Einstellungen → Sicherheit</em> ein App-Passwort
						erstellen (z. B. „Claude“). Es lässt sich dort jederzeit wieder widerrufen.
					</li>
					<li>
						Im KI-Assistenten die Adresse oben als MCP-Server (HTTP) eintragen, mit dem Header
						<code>Authorization: Bearer &lt;App-Passwort&gt;</code>. Für Claude Code:
						<pre class="dr-mcp-cmd">{{ claudeCommand }}</pre>
					</li>
				</ol>
				<p class="dr-mcp-hint">
					Lesen können Assistenten alles, was das Mitglied in der App sieht; ändern lässt sich nur:
					neue mögliche Sponsoren und neue Vorlagen für Anschreiben anlegen. Bestehendes wird nicht
					geändert, und es werden keine Mails verschickt. Jeder Zugriff wird
					im Nextcloud-Protokoll vermerkt.
				</p>
			</template>
		</NcSettingsSection>
	</div>
</template>

<script setup>
import { showError, showSuccess } from '@nextcloud/dialogs'
import { loadState } from '@nextcloud/initial-state'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import NcSettingsSection from '@nextcloud/vue/components/NcSettingsSection'
import NcSettingsSelectGroup from '@nextcloud/vue/components/NcSettingsSelectGroup'
import { computed, ref } from 'vue'
import { errorMessage, setAllowedGroup, setMcpEnabled } from '../api.js'

const initial = loadState('donationreceipts', 'allowed-group', '')
const groups = ref(initial ? [initial] : [])
const mcp = ref(loadState('donationreceipts', 'mcp', { enabled: false, url: '' }))
const savingMcp = ref(false)

const claudeCommand = computed(() => `claude mcp add --transport http spendenbescheinigungen ${mcp.value.url} --header "Authorization: Bearer <App-Passwort>"`)

async function save(value) {
	// Single group only: keep the most recently picked one.
	const groupId = value.length ? value[value.length - 1] : ''
	groups.value = groupId ? [groupId] : []
	try {
		await setAllowedGroup(groupId)
		showSuccess(groupId ? `Gruppe „${groupId}“ gespeichert` : 'Keine Gruppe mehr berechtigt')
	} catch (e) {
		showError(errorMessage(e))
	}
}

async function saveMcp(enabled) {
	savingMcp.value = true
	try {
		await setMcpEnabled(enabled)
		mcp.value = { ...mcp.value, enabled }
		showSuccess(enabled ? 'MCP-Schnittstelle eingeschaltet' : 'MCP-Schnittstelle ausgeschaltet')
	} catch (e) {
		showError(errorMessage(e))
	} finally {
		savingMcp.value = false
	}
}

async function copy(text) {
	try {
		await navigator.clipboard.writeText(text)
		showSuccess('Kopiert')
	} catch {
		window.prompt('Adresse', text)
	}
}
</script>

<style scoped>
.dr-mcp-url {
	display: flex;
	align-items: center;
	gap: 8px;
	flex-wrap: wrap;
}

.dr-mcp-url code,
.dr-mcp-cmd {
	padding: 4px 8px;
	border-radius: var(--border-radius);
	background: var(--color-background-dark);
	word-break: break-all;
}

.dr-mcp-cmd {
	white-space: pre-wrap;
	margin: 6px 0;
}

.dr-mcp-steps {
	list-style: decimal;
	padding-inline-start: 24px;
	margin: 8px 0;
}

.dr-mcp-steps li {
	margin-bottom: 6px;
}

.dr-mcp-hint {
	color: var(--color-text-maxcontrast);
}
</style>
