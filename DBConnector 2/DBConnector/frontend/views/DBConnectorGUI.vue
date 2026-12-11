<template>
  <v-container fluid class="d-flex pa-0 fill-height">
    <v-navigation-drawer app permanent width="280" class="pa-4 blue darken-3 white--text">
      <v-card class="pa-2 mb-4" color="light-green" dark>
        <v-card-title>Datenquellen & Parameter</v-card-title>
      </v-card>
      <v-btn
        v-for="btn in dataSourceButtons"
        :key="btn"
        @click="openModal(btn)"
        :color="btn === 'Datentabellen' ? (selectedTables.length > 0 ? 'success' : 'white') : (selected[btn] ? 'success' : 'white')"
        class="mb-2"
        block
        depressed
      >
        {{ btn }}
      </v-btn>

      <v-card class="pa-2 my-4" color="light-green" dark>
        <v-card-title>Sortierung & Gruppierung</v-card-title>
      </v-card>
      <v-btn
        v-for="btn in sortGroupButtons"
        :key="btn"
        @click="openModal(btn)"
        :color="selected[btn] ? 'success' : 'white'"
        class="mb-2"
        block
        depressed
      >
        {{ btn }}
      </v-btn>

      
      <v-spacer></v-spacer>

      <v-btn color="error" class="mb-2" block @click="cancelAllSelections">Abbrechen</v-btn>
      <v-btn color="success" block @click="confirmSelections">Bestätigen</v-btn>
    </v-navigation-drawer>

    <v-divider vertical class="black-divider"></v-divider>

<v-main class="blue-grey lighten-4 d-flex flex-column pa-4 flex-grow-1">
  <v-card class="pa-4 flex-grow-1 d-flex flex-column width=100%">
    <v-card-title class="headline">Abfrageergebnis</v-card-title>

<v-card-text class="flex-grow-1">

  <!-- TABLE VIEW -->
  <div v-if="!showChart">
    <div v-if="queryResult && queryResult.length" class="flex-grow-1 overflow-auto">
      <v-data-table
        :headers="tableHeaders"
        :items="queryResult"
        class="elevation-1"
        fixed-header
        height="auto"
      ></v-data-table>

      <!-- DIAGRAM BUTTON -->
      <div class="mt-5">
        <v-btn color="primary" variant="flat" @click="openDiagramSettings">
          DIAGRAMM ANZEIGEN
        </v-btn>
      </div>
    </div>

    <div v-else-if="queryResult && queryResult.error">
      <p class="error--text">{{ queryResult.error }}</p>
    </div>

    <div v-else>
      <p>Hier werden die Ergebnisse Ihrer Abfrage angezeigt.</p>
      <p>Wählen Sie Optionen und klicken Sie auf 'Bestätigen' für die finale Abfrage.</p>
    </div>
  </div>

  <!-- CHART VIEW -->
  <div v-else class="mx-auto mt-10">
    <v-card>
      <v-card-text>
        <div style="font-size:1.25rem; font-weight:700; margin-bottom:.6rem;">
          Diagramm
        </div>

        <div class="mb-4" style="color:#555">
          <div style="font-weight:700">
            X-Achse: <span style="font-weight:800">{{ axisLabelX }}</span>
            &nbsp;|&nbsp;
            Y-Achse: <span style="font-weight:800">{{ axisLabelY }}</span>
          </div>
          <div style="font-size:.9rem; color:#777">
            Diagramm zeigt {{ axisLabelY }} pro {{ axisLabelX }}.
          </div>
        </div>

        <div class="mb-4" style="color:#555">
          <div style="font-weight:800">{{ chartCaption }}</div>
        </div>

        <div style="font-weight:700; margin-bottom:.3rem;">Diagrammtyp auswählen</div>
        <v-radio-group v-model="diagramChartType" inline>
          <v-radio label="Balkendiagramm" value="bar" />
          <v-radio label="Liniendiagramm" value="line" />
          <v-radio label="Kreisdiagramm" value="pie" />
        </v-radio-group>

        <v-divider class="my-4" />

        <div v-if="chartSeries.labels.length === 0" style="color:#777">
          Keine Daten für Diagramm. Bitte Diagramm-Einstellungen prüfen.
        </div>

        <!-- BAR -->
        <div v-else-if="diagramChartType === 'bar'" class="chartBox">
          <div class="barRow">
            <div v-for="(lbl, idx) in chartSeries.labels" :key="`bar-${idx}`" class="barCol">
              <div class="barValue">{{ chartSeries.values[idx] }}</div>

              <div
                class="bar"
                :title="`${lbl} → ${chartSeries.values[idx]}`"
                :style="{ height: barHeight(chartSeries.values[idx]) + '%', backgroundColor: colorForIndex(idx) }"
              ></div>

              <div class="barLabel">{{ lbl }}</div>
            </div>
          </div>
        </div>

        <!-- LINE -->
        <div v-else-if="diagramChartType === 'line'" class="chartBox">
          <svg class="lineSvg" viewBox="0 0 1000 300" preserveAspectRatio="none">
            <line
              v-for="(seg, i) in lineSegments"
              :key="`seg-${i}`"
              :x1="seg.x1"
              :y1="seg.y1"
              :x2="seg.x2"
              :y2="seg.y2"
              :stroke="seg.color"
              stroke-width="3"
            />
            <template v-for="(p, i) in linePointObjects" :key="`pt-${i}`">
              <circle :cx="p.x" :cy="p.y" r="6" :fill="colorForIndex(i)">
                <title>{{ p.label }} → {{ p.value }}</title>
              </circle>
              <text :x="p.x + 10" :y="p.y - 10" font-size="14" fill="#555">
                {{ p.value }}
              </text>
            </template>
          </svg>

          <div class="lineLabels">
            <div v-for="(lbl, idx) in chartSeries.labels" :key="`line-lbl-${idx}`" class="lineLbl">
              {{ lbl }}: {{ chartSeries.values[idx] }}
            </div>
          </div>
        </div>

        <!-- PIE -->
        <div v-else class="chartBox">
          <div class="pieWrap">
            <svg class="pieSvg" viewBox="0 0 200 200">
              <template v-for="(seg, idx) in pieSegments" :key="`pie-${idx}`">
                <path :d="seg.d" :fill="seg.fill">
                  <title>{{ seg.label }} → {{ seg.value }} ({{ piePercent(seg.value) }}%)</title>
                </path>
              </template>
            </svg>

            <div class="pieLegend">
              <div v-for="(lbl, idx) in chartSeries.labels" :key="`pie-l-${idx}`">
                <span class="legendDot" :style="{ background: pieSegments[idx]?.fill }"></span>
                {{ lbl }} : {{ chartSeries.values[idx] }} ({{ piePercent(chartSeries.values[idx]) }}%)
              </div>
            </div>
          </div>
        </div>

        <div v-if="diagramChartType !== 'pie' && chartSeries.labels.length" class="legendRow mt-4">
          <div v-for="(lbl, idx) in chartSeries.labels" :key="`leg-${idx}`" class="legendItem">
            <span class="legendDot" :style="{ backgroundColor: colorForIndex(idx) }"></span>
            {{ lbl }}
          </div>
        </div>

        <div class="mt-6 d-flex justify-center">
          <v-btn variant="outlined" @click="showChart = false">Zurück zur Tabelle</v-btn>
        </div>
      </v-card-text>
    </v-card>
  </div>
</v-card-text>


<v-card-actions class="justify-end mt-2">
  <v-btn color="primary" small @click="openSaveDialog">
    Abfrage speichern
  </v-btn>
</v-card-actions>
    </v-card>
  </v-main>

<v-navigation-drawer app right permanent width="300" class="pa-4 light-green lighten-3">
  <div class="d-flex align-center mb-4">
  </div>

        <v-card class="mb-4" outlined>
        <v-card-title>
          Zuletzt genutzt
          <v-spacer></v-spacer>
          <v-icon>mdi-history</v-icon>
        </v-card-title>

        <v-list dense>
          <v-list-item
            v-for="(item, index) in savedQueries"
            :key="item.id || index"
            class="saved-query-item"
          >
            <!-- Stern / Text = Abfrage laden -->
            <v-list-item-icon @click="openSavedQuery(item)">
              <v-icon>mdi-star-outline</v-icon>
            </v-list-item-icon>

            <v-list-item-content @click="openSavedQuery(item)">
              {{ item.name || '(ohne Name)' }}
            </v-list-item-content>

            <!-- Mülleimer = Abfrage löschen -->
            <v-list-item-icon @click.stop="deleteSavedQuery(item)">
              <v-icon color="red">mdi-delete</v-icon>
            </v-list-item-icon>
          </v-list-item>

          <v-list-item v-if="recentSearches.length === 0">
            <v-list-item-content>
              Keine gespeicherten Suchen.
            </v-list-item-content>
          </v-list-item>
        </v-list>
      </v-card>


<!-- Favoriten -->
<v-card class="mb-4" outlined>
  <v-card-title>
    Favoriten
    <v-spacer />
    <v-icon>mdi-star</v-icon>
  </v-card-title>

  <v-list dense>
    <!-- TODO: hier später die echten Favoriten dynamisch laden -->
    <v-list-item v-for="i in 3" :key="i">
      <v-list-item-icon>
        <v-icon>mdi-star-outline</v-icon>
      </v-list-item-icon>
      <v-list-item-content>
        Suchname {{ i }}
      </v-list-item-content>
    </v-list-item>
  </v-list>
</v-card>
</v-navigation-drawer>

<v-dialog v-model="showModal" max-width="500">
      <v-card>
        <v-card-title>{{ displayModalTitle }} auswählen</v-card-title>
        <v-card-text>
          <v-select
            v-if="['Suchparameter', 'Gruppierung', 'Sortierspalte', 'Aggregationsfunktionen'].includes(currentModalTitle) && allColumnsForSelection.length > 0"
            :items="allColumnsForSelection"
            label="Spalte auswählen"
            v-model="selectedColumnForParam"
            item-title="fullName"
            item-value="fullName"
            return-object
            dense
            outlined
            class="mb-4"
          ></v-select>


          <template v-if="currentModalTitle === 'Aggregationsfilter'">
            <v-select
              :items="['>', '<', '=']"
              label="Operator auswählen"
              v-model="selectedHavingOperator"
              dense
              outlined
              class="mb-4"
            ></v-select>
            <v-text-field
              v-model.number="selectedHavingValue"
              label="Wert eingeben"
              type="number"
              class="mt-4"
            ></v-text-field>
          </template>

          <v-checkbox
            v-for="option in modalOptions"
            :key="option.fullName || option"
            :label="option.columnName || option" 
            v-model="selectedOptionsTemp"
            :value="option.fullName || option" 
            :multiple="isMultiSelectModal(currentModalTitle)"
          ></v-checkbox>
          
          <v-text-field
            v-if="currentModalTitle === 'Suchparameter' && selectedOptionsTemp.length > 0 && selectedColumnForParam"
            v-model="searchParamValue"
            label="Wert eingeben"
            class="mt-4"
          ></v-text-field>

        </v-card-text>
        <v-card-actions>
          <v-btn @click="clearAll" text>Keine</v-btn>
          <v-btn @click="selectAll" text v-if="currentModalTitle !== 'Datentabellen'">Alle</v-btn>
          <v-spacer></v-spacer>
          <v-btn @click="closeModal(false)" text>Abbrechen</v-btn>
          <v-btn @click="closeModal(true)" color="primary">Bestätigen</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

<!-- Dialog Filter benennen -->
<v-dialog v-model="showSaveDialog" max-width="500">
  <v-card>
    <v-card-title>Filter benennen</v-card-title>
    <v-card-text>
      <v-text-field
        v-model="saveQueryName"
        label="z. B. Mein Filter A"
        outlined
        dense
      />
    </v-card-text>
    <v-card-actions class="justify-end">
      <v-btn text @click="showSaveDialog = false">Abbrechen</v-btn>
      <v-btn color="primary" @click="confirmSaveDialog">Speichern</v-btn>
    </v-card-actions>
  </v-card>
</v-dialog>
  </v-container>

  <!-- Dialog abfrage laden -->
  <v-dialog v-model="showLoadDialog" max-width="520">
  <v-card>
    <v-card-title class="text-h6">Abfrage laden</v-card-title>

    <v-card-text>
  
      Möchten Sie die Abfrage
      <strong>{{ selectedSavedQuery?.name || 'ohne Name' }}</strong>
      laden?
    </v-card-text>

<v-card-actions class="load-actions">
  <v-spacer />

  <v-btn text @click="showLoadDialog = false">
    Abbrechen
  </v-btn>

  <v-btn
    color="primary"
    class="btn-wrap"
    @click="loadSavedQuery(true)"
  >
    Abfrage laden & erneut ausführen
  </v-btn>
</v-card-actions>


  </v-card>
</v-dialog>

<!-- DIAGRAM SETTINGS MODAL -->
<v-dialog v-model="showDiagramSettings" max-width="900">
  <v-card>
    <v-card-title class="text-h6">Diagramm-Einstellungen</v-card-title>

    <v-card-text>
      <v-select
        label="X-Achse (Kategorie)"
        :items="tableColumns"
        v-model="diagramSettings.x"
        variant="outlined"
        placeholder="Spalte auswählen"
      />

      <v-select
        class="mt-3"
        label="Y-Achse (Wert)"
        :items="yAxisOptions"
        v-model="diagramSettings.y"
        variant="outlined"
        placeholder="Spalte auswählen"
        hint="Tipp: Wähle 'Anzahl (Count)' wenn Y keine numerische Spalte ist."
        persistent-hint
      />

      <v-select
        class="mt-3"
        label="Diagrammtyp"
        :items="diagramTypeOptions"
        v-model="diagramSettings.type"
        variant="outlined"
      />
    </v-card-text>

    <v-card-actions class="justify-end">
      <v-btn variant="outlined" @click="showDiagramSettings = false">ABBRECHEN</v-btn>
      <v-btn color="primary" variant="flat" @click="applyDiagramSettings">ANZEIGEN</v-btn>
    </v-card-actions>
  </v-card>
</v-dialog>


</template>

<script>
import axios from 'axios';
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { call } from '@/composables/useCall';
import { errorHandler, internalErrorHandler, successHandler } from '@/composables/useAlert';

export default {
  name: 'DBConnectorGUI',
  setup() {
    const selected = reactive({});
    const selectedOptionsTemp = ref([]);
    const showModal = ref(false);
    const currentModalTitle = ref('');
    const modalOptions = ref([]);
    const chartType = ref(null);
    const showNamePrompt = ref(false);
    const newSearchName = ref('');
    const recentSearches = ref([]);
    const showLoadDialog = ref(false);
    const selectedSavedQuery = ref(null);
    const savedQueries = ref([]);
  const openSavedQuery = (item) => {
  selectedSavedQuery.value = item;
  showLoadDialog.value = true;
};
const filters = ref({});

const loadSavedQuery = async (rerun = true) => {
  try {
    const id = selectedSavedQuery.value?.id;
    if (!id) {
      internalErrorHandler({ title: "Fehler", message: "Saved Query hat keine ID." });
      return;
    }

    // die Details der gespeicherten Abfrage aus dem Backend
    const res = await axios.get(`/api/saved-queries/${id}`);
    const saved = res.data;

    let cfg;
    try {
      cfg = JSON.parse(saved.sql_text);
    } catch (e) {
      console.error("FAILED PARSE sql_text ❌", e, saved?.sql_text);
      internalErrorHandler({ title: "Fehler", message: "sql_text ist kein gültiges JSON." });
      return;
    }

   
    if (cfg.selectedTables) {
      selectedTables.value = [...cfg.selectedTables];
    }

    if (cfg.selectedColumns) {
      selectedColumns.value = [...cfg.selectedColumns];
    }

  
    if (cfg.filters && typeof cfg.filters === "object") {
     
      Object.assign(selected, cfg.filters);
    }

    
    if (!selected.Daten || !Array.isArray(selected.Daten)) {
      selected.Daten = [];
    }

    
    if (!cfg?.filters?.Daten) {
      selected.Daten = (selectedColumns.value || [])
        .map(col => col?.fullName)
        .filter(Boolean);
    }

 
    showLoadDialog.value = false;

    internalErrorHandler({
      title: "Info",
      message: `Abfrage geladen: ${saved?.name || id}`,
    });

    if (rerun && typeof confirmSelections === "function") {
      await confirmSelections();
    }
  } catch (e) {
    console.error("LOAD FAILED ❌", e);

    const msg = e?.response?.data?.message || e?.message || String(e);

    internalErrorHandler({
      title: "Fehler",
      message: `Konnte die gespeicherte Abfrage nicht laden. (${msg})`,
    });
  }
};

// Abfrage löschen
const deleteSavedQuery = async (item) => {
      if (!item || !item.id) {
        internalErrorHandler({
          title: 'Fehler',
          message: 'Diese gespeicherte Abfrage hat keine g  ltige ID.',
        });
        return;
      }

      const confirmed = window.confirm(
        `Moechten Sie die Abfrage "${item.name || ''}" wirklich loeschen?`
      );
      if (!confirmed) {
        return;
      }

      try {
        await axios.delete(`/api/saved-queries/${item.id}`);

        // Lokal aus den Listen entfernen
        savedQueries.value = savedQueries.value.filter((q) => q.id !== item.id);
        recentSearches.value = recentSearches.value.filter((q) => q.id !== item.id);

        successHandler({
          title: 'Erfolg',
          message: 'Die gespeicherte Abfrage wurde geloescht.',
        });
      } catch (error) {
        errorHandler(error, {
          title: 'Fehler',
          message: 'Die Abfrage konnte nicht gel  scht werden.',
        });
      }
    };

// --- Dialog / Formular für gespeicherte Abfragen ---
const showSaveDialog = ref(false);
const saveQueryName = ref('');
const saveQueryDescription = ref('');
const currentSqlText = ref('');

const openSaveDialog = () => {

  saveQueryName.value = newSearchName.value || '';
  showSaveDialog.value = true;
};

const confirmSaveDialog = () => {
  const trimmed = saveQueryName.value.trim();

  if (!trimmed) {
    alert('Bitte einen Namen für die Abfrage eingeben.');
    return;
  }

  // Nama dari dialog dipakai sebagai Name der Suche
  newSearchName.value = trimmed;

  showSaveDialog.value = false;

 
  saveCurrentQuery();
};



        // --- Saved Queries (DIZ-in-a-Box) ---

    const fetchSavedQueries = async () => {
      try {
        const res = await axios.get('/api/saved-queries');
        savedQueries.value = res.data || [];
      } catch (e) {
        console.error('Fehler beim Laden der gespeicherten Suchen', e);
      }
    };

const saveCurrentQuery = async () => {
  if (!newSearchName.value) {
    alert('Bitte einen Namen für die Abfrage eingeben.');
    return;
  }

  const rawConfig = {
    selectedTables: selectedTables.value,
    selectedColumns: selectedColumns.value,
    filters: selected,
  };

  const sqlText = JSON.stringify(rawConfig, null, 2);

  try {
    const res = await axios.post('/api/saved-queries', {
      name: newSearchName.value,
      description: saveQueryDescription.value,
      sql_text: sqlText,
    });

    // Neueste zuerst anzeigen
    savedQueries.value.unshift(res.data);
    recentSearches.value = savedQueries.value.slice(0, 10);

    newSearchName.value = '';
    saveQueryDescription.value = '';
    showSaveDialog.value = false;
  } catch (e) {
    console.error('Fehler beim Speichern der Suche', e);
    alert('Speichern fehlgeschlagen');
  }
};
    
    
    const queryResult = ref(null); 
    // ===== Diagram state =====
const showDiagramSettings = ref(false);
const showChart = ref(false);
const diagramChartType = ref("bar");

const diagramSettings = reactive({
  x: "",
  y: "__count__",
  type: "bar",
});

const diagramTypeOptions = [
  { title: "Balkendiagramm", value: "bar" },
  { title: "Liniendiagramm", value: "line" },
  { title: "Kreisdiagramm", value: "pie" },
];

const tableColumns = computed(() => {
  if (!queryResult.value?.length) return [];
  return Object.keys(queryResult.value[0] || {});
});

const isNumericColumn = (col) => {
  const rows = queryResult.value || [];
  if (!rows.length) return false;
  let hasNumeric = false;

  for (const row of rows) {
    const v = row[col];
    if (v === null || v === undefined || v === "") continue;
    const n = Number(v);
    if (!Number.isNaN(n) && Number.isFinite(n)) hasNumeric = true;
    else return false;
  }
  return hasNumeric;
};

const yAxisOptions = computed(() => {
  const cols = tableColumns.value.map((c) => ({
    title: c + (isNumericColumn(c) ? " (numeric)" : ""),
    value: c,
  }));
  return [{ title: "Anzahl (Count)", value: "__count__" }, ...cols];
});

const chartSeries = computed(() => {
  const items = queryResult.value || [];
  if (!items.length) return { labels: [], values: [] };
  if (!diagramSettings.x) return { labels: [], values: [] };

  const xCol = diagramSettings.x;
  const yCol = diagramSettings.y;
  const map = new Map();

  for (const row of items) {
    const rawX = row[xCol];
    const xVal = rawX === null || rawX === undefined || rawX === "" ? "NULL" : String(rawX);
    if (!map.has(xVal)) map.set(xVal, 0);

    if (yCol === "__count__") {
      map.set(xVal, map.get(xVal) + 1);
      continue;
    }

    const yRaw = row[yCol];
    const yNum = Number(yRaw);
    if (yRaw === null || yRaw === undefined || yRaw === "" || Number.isNaN(yNum)) {
      map.set(xVal, map.get(xVal) + 1);
    } else {
      map.set(xVal, map.get(xVal) + yNum);
    }
  }

  const labels = Array.from(map.keys());
  const values = labels.map((l) => map.get(l));
  return { labels, values };
});

const axisLabelX = computed(() => diagramSettings.x || "-");
const axisLabelY = computed(() => (diagramSettings.y === "__count__" ? "Anzahl (Count)" : diagramSettings.y || "-"));

const seriesPalette = [
  "#3b82f6", "#22c55e", "#f97316", "#a855f7",
  "#ef4444", "#14b8a6", "#eab308", "#64748b",
];
const colorForIndex = (i) => seriesPalette[i % seriesPalette.length];

const aggregationLabel = computed(() => {
  if (diagramSettings.y === "__count__") return "Anzahl (Count)";
  return `Summe von ${diagramSettings.y}`;
});
const chartCaption = computed(() => `Das Diagramm zeigt ${aggregationLabel.value} gruppiert nach ${axisLabelX.value}.`);

const maxValue = computed(() => Math.max(...(chartSeries.value.values || [0]), 1));
const barHeight = (v) => (Number(v) / maxValue.value) * 100;

const linePointObjects = computed(() => {
  const { labels, values } = chartSeries.value;
  if (!values.length) return [];
  const max = Math.max(...values, 1);
  const stepX = values.length === 1 ? 0 : 1000 / (values.length - 1);

  return values.map((v, i) => {
    const x = i * stepX;
    const y = 280 - (v / max) * 260;
    return { x, y, label: labels[i], value: v };
  });
});

const lineSegments = computed(() => {
  const pts = linePointObjects.value;
  if (!pts || pts.length < 2) return [];
  return pts.slice(0, -1).map((p, i) => ({
    x1: p.x,
    y1: p.y,
    x2: pts[i + 1].x,
    y2: pts[i + 1].y,
    color: colorForIndex(i),
  }));
});

const pieTotal = computed(() => chartSeries.value.values.reduce((a, b) => a + b, 0));
const piePercent = (v) => {
  const total = pieTotal.value || 1;
  return Math.round((v / total) * 100);
};

const polarToCartesian = (cx, cy, r, angle) => {
  const rad = ((angle - 90) * Math.PI) / 180.0;
  return { x: cx + r * Math.cos(rad), y: cy + r * Math.sin(rad) };
};

const describeArc = (cx, cy, r, startAngle, endAngle) => {
  const start = polarToCartesian(cx, cy, r, endAngle);
  const end = polarToCartesian(cx, cy, r, startAngle);
  const largeArcFlag = endAngle - startAngle <= 180 ? "0" : "1";
  return ["M", start.x, start.y, "A", r, r, 0, largeArcFlag, 0, end.x, end.y, "L", cx, cy, "Z"].join(" ");
};

const pieSegments = computed(() => {
  const { labels, values } = chartSeries.value;
  if (!values.length) return [];
  const total = values.reduce((a, b) => a + b, 0) || 1;
  let start = 0;

  return values.map((v, idx) => {
    const angle = (v / total) * 360;
    const end = start + angle;
    const d = describeArc(100, 100, 80, start, end);
    const seg = { d, fill: colorForIndex(idx), label: labels[idx], value: v };
    start = end;
    return seg;
  });
});

const openDiagramSettings = () => {
  if (!queryResult.value?.length) {
    internalErrorHandler({ title: "Hinweis", message: "Keine Daten vorhanden. Bitte zuerst eine Abfrage ausführen." });
    return;
  }
  if (!diagramSettings.x && tableColumns.value.length) {
    diagramSettings.x = tableColumns.value[0];
  }
  showDiagramSettings.value = true;
};

const applyDiagramSettings = () => {
  if (!diagramSettings.x) {
    internalErrorHandler({ title: "Hinweis", message: "Bitte X-Achse auswählen." });
    return;
  }
  diagramChartType.value = diagramSettings.type;
  showDiagramSettings.value = false;
  showChart.value = true;
};


watch(queryResult, () => {
  showChart.value = false;
});

    
    const tables = ref([]); 
    const loadingTables = ref(false);
    const availableTables = ref([]);
    const availableColumnsPerTable = reactive({});
    const selectedTables = ref([]); 
    const selectedColumns = ref([]); 

    

    const selectedColumnForParam = ref(null);
    const searchParamValue = ref('');
    
    const selectedHavingOperator = ref(null);
    const selectedHavingValue = ref(null);

    const route = useRoute();
    const connectionId = computed(() => route.params.id || 1);

    const allColumnsForSelection = computed(() => {
      if (selectedTables.value.length === 0) {
          return [];
      }
      let allCols = [];
      selectedTables.value.forEach(tableName=> {
        if (availableColumnsPerTable[tableName]){
          availableColumnsPerTable[tableName].forEach(colName=> {
            allCols.push({
              fullName:`${tableName}.${colName}`,
              columnName:colName
            });
          });
        }
      });
      return allCols;
    });

    const dataSourceButtons = computed(() => ['Datentabellen', 'Daten', 'Suchparameter', 'Filterparameter']);
    const sortGroupButtons = computed(() => ['Gruppierung','Aggregationsfunktionen', 'Gruppenbedingung','Sortierreihenfolge']);
    const chartTypes = computed(() => []);

    const displayModalTitle = computed(() => {
        switch (currentModalTitle.value) {
            case 'Aggregationsfunktionen': return 'Aggregationsfunktionen';
            case 'Aggregationsfilter': return 'Gruppenbedingung';
            case 'Sortierspalte': return 'Sortierkriterium';
            default: return currentModalTitle.value;
        }
    });

    const tableHeaders = computed(() => {
      if (!queryResult.value || !queryResult.value.length) {
          return [];
      }
     
      return Object.keys(queryResult.value[0]).map(key => ({
        title: key,   
        key: key,     
        sortable: true 
      }));
    });

    const isMultiSelectModal = (modalTitle) => {
        return ['Datentabellen', 'Daten', 'Aggregationsfunktionen', 'Sortierreihenfolge'].includes(modalTitle);
    };

    const openModal = async (type) => {
      switch (type) {
          case 'Filterparameter': currentModalTitle.value = 'Aggregationsfunktionen'; break;
          case 'Gruppenbedingung': currentModalTitle.value = 'Aggregationsfilter'; break;
          case 'Sortierkriterium': currentModalTitle.value = 'Sortierspalte'; break;
          default: currentModalTitle.value = type;
      }

      selectedOptionsTemp.value = [];
      selectedColumnForParam.value = null;
      searchParamValue.value = '';
      selectedHavingOperator.value = null;
      selectedHavingValue.value = null;

      if (Object.keys(availableTables.value).length === 0) {
        await fetchTablesAndColumns();
      }

      const requiresTableSelection = !['Datentabellen', 'Sortierreihenfolge'].includes(currentModalTitle.value);
      if (requiresTableSelection && selectedTables.value.length === 0) {
          internalErrorHandler({ title: "Hinweis", message: "Bitte wählen Sie zuerst eine Datentabelle aus." });
          return;
      }

      switch (currentModalTitle.value) {
        case 'Datentabellen':
          modalOptions.value = availableTables.value;
          selectedOptionsTemp.value = [...selectedTables.value];
          break;
        case 'Daten':
          modalOptions.value = allColumnsForSelection.value;
          selectedOptionsTemp.value = selectedColumns.value.map(col => col.fullName);
          break;
        case 'Suchparameter':
            modalOptions.value = [
                'Genau gleich (=)', 'Weniger als (<)', 'Weniger oder gleich (<=)',
                'Größer als (>)', 'Größer oder gleich (>=)', 'Ungleich (!= oder <>)',
                'Enthält Text (LIKE)'
            ];
            if (selected.Suchparameter) { // Use 'selected' for initial state
                selectedOptionsTemp.value = [...selected.Suchparameter.options];
                selectedColumnForParam.value = allColumnsForSelection.value.find(c => c.fullName === selected.Suchparameter.column);
                searchParamValue.value = selected.Suchparameter.value || '';
            }
            break;
        case 'Aggregationsfunktionen':
            modalOptions.value = [
                'Durchschnitt (AVG)', 'Summe (SUM)', 'Minimum (MIN)', 'Maximum (MAX)', 'Anzahl (COUNT)'
            ];
            if (selected.Aggregationsfunktionen) { // Use 'selected' for initial state
                selectedOptionsTemp.value = [...selected.Aggregationsfunktionen.options];
                selectedColumnForParam.value = allColumnsForSelection.value.find(c => c.fullName === selected.Aggregationsfunktionen.column);
            }
            break;
        case 'Gruppierung':
            modalOptions.value = allColumnsForSelection.value;
            if (selected.Gruppierung) selectedColumnForParam.value = allColumnsForSelection.value.find(c => c.fullName === selected.Gruppierung.column);
            break;
        case 'Aggregationsfilter':
            // Check if grouping and aggregation function are selected
            if (!selected.Gruppierung || !selected.Gruppierung.column) {
                internalErrorHandler({ title: "Hinweis", message: "Bitte wählen Sie zuerst eine Spalte für die Gruppierung aus." });
                return;
            }
            if (!selected.Aggregationsfunktionen || !selected.Aggregationsfunktionen.column || !selected.Aggregationsfunktionen.options || selected.Aggregationsfunktionen.options.length === 0) {
                internalErrorHandler({ title: "Hinweis", message: "Bitte wählen Sie zuerst eine Aggregationsfunktion aus." });
                return;
            }
            if (selected.Aggregationsfilter) { // Use 'selected' for initial state
                selectedHavingOperator.value = selected.Aggregationsfilter.operator;
                selectedHavingValue.value = selected.Aggregationsfilter.value;
            }
            break;
        case 'Sortierspalte':
            modalOptions.value = allColumnsForSelection.value;
            if (selected.Sortierspalte) selectedColumnForParam.value = allColumnsForSelection.value.find(c => c.fullName === selected.Sortierspalte.column);
            break;
        case 'Sortierreihenfolge':
            modalOptions.value = ['Aufsteigend (A-Z, 1-9)', 'Absteigend (Z-A, 9-1)'];
            if (selected.Sortierreihenfolge) selectedOptionsTemp.value = [...selected.Sortierreihenfolge];
            break;
        default:
          modalOptions.value = []; // Default value if no matching type is found
      }
      showModal.value = true;
    };

    const closeModal = async (confirm) => {
      if (confirm) {
        if (currentModalTitle.value === 'Datentabellen') {
            const newSelectedTables = [...selectedOptionsTemp.value];
            
            const tablesChanged = selectedTables.value.length !== newSelectedTables.length || 
                                 !selectedTables.value.every(val => newSelectedTables.includes(val));

            if (tablesChanged) {
                const excludedKeys = ['Datentabellen', 'Daten']; 
                for (const key of Object.keys(selected)) {
                    if (!excludedKeys.includes(key)) delete selected[key];
                }
                selectedColumns.value = [];
                selectedColumnForParam.value = null;
                searchParamValue.value = '';
                selectedHavingOperator.value = null;
                selectedHavingValue.value = null;
                queryResult.value = null; 
                currentSqlText.value = '';     
            }

            selectedTables.value = newSelectedTables;
            if (selectedTables.value.length > 0) {
                selected.Datentabellen = true; 
            } else {
                delete selected.Datentabellen;
            }

            if (selectedTables.value.length > 1) {
                internalErrorHandler({ title: "Hinweis", message: `Mehrere Tabellen ausgewählt: ${selectedTables.value.join(', ')}. Die Verknüpfung erfolgt bei der finalen Abfrage. Bitte klicken Sie auf "Daten", um Spalten auszuwählen.` });
            } else if (selectedTables.value.length === 1) {
                successHandler(`Tabelle '${selectedTables.value[0]}' ausgewählt.`);
            } else {
                internalErrorHandler({ title: "Hinweis", message: "Keine Tabelle ausgewählt." });
            }

        } else if (currentModalTitle.value === 'Daten') {
            selectedColumns.value = selectedOptionsTemp.value.map(fullName => 
                allColumnsForSelection.value.find(col => col.fullName === fullName)
            ).filter(Boolean); 
            
            selected.Daten = selectedColumns.value.length > 0 ? selectedColumns.value.map(col => col.fullName) : null;
            
            if (selectedColumns.value.length > 0) {
                successHandler(`Spalten ausgewählt: ${selectedColumns.value.map(c => c.columnName).join(', ')}`);
            } else {
                 delete selected.Daten; 
            }

        } else if (currentModalTitle.value === 'Suchparameter') {
            if (selectedOptionsTemp.value.length > 0 && selectedColumnForParam.value && searchParamValue.value !== '') {
                selected.Suchparameter = { 
                    options: [...selectedOptionsTemp.value],
                    column: selectedColumnForParam.value.fullName,
                    value: searchParamValue.value
                };
            } else {
                delete selected.Suchparameter; 
                internalErrorHandler({ title: "Fehler", message: "Bitte wählen Sie eine Option, eine Spalte und einen Wert aus." });
            }
        } else if (currentModalTitle.value === 'Aggregationsfunktionen') {
            if (selectedOptionsTemp.value.length > 0 && selectedColumnForParam.value) {
                selected.Aggregationsfunktionen = { 
                    options: [...selectedOptionsTemp.value], 
                    column: selectedColumnForParam.value.fullName, 
                    type: selectedOptionsTemp.value[0].split(' ')[0].toLowerCase() 
                };
                selected.Filterparameter = true; 
            } else {
                delete selected.Aggregationsfunktionen; 
                delete selected.Filterparameter; 
                internalErrorHandler({ title: "Fehler", message: "Bitte wählen Sie eine Aggregationsfunktion und eine Spalte aus." });
            }
        } else if (currentModalTitle.value === 'Gruppierung') {
            if (selectedColumnForParam.value) {
                 selected.Gruppierung = { 
                    column: selectedColumnForParam.value.fullName
                };
            } else {
                delete selected.Gruppierung; 
                internalErrorHandler({ title: "Fehler", message: "Bitte wählen Sie eine Spalte aus." });
            }
        } else if (currentModalTitle.value === 'Aggregationsfilter') {
            if (selectedHavingOperator.value && selectedHavingValue.value !== null) {
                selected.Aggregationsfilter = { 
                    operator: selectedHavingOperator.value,
                    value: selectedHavingValue.value
                };
                selected.Gruppenbedingung = true; 
            } else {
                delete selected.Aggregationsfilter; 
                delete selected.Gruppenbedingung; 
                internalErrorHandler({ title: "Fehler", message: "Bitte wählen Sie einen Operator und geben Sie einen Wert ein." });
            }
        } else if (currentModalTitle.value === 'Sortierspalte') {
            if (selectedColumnForParam.value) {
                selected.Sortierspalte = { 
                    column: selectedColumnForParam.value.fullName
                };
                selected.Sortierkriterium = true; 
            } else {
                delete selected.Sortierspalte; 
                delete selected.Sortierkriterium; 
                internalErrorHandler({ title: "Fehler", message: "Bitte wählen Sie eine Spalte aus." });
            }
        } else if (currentModalTitle.value === 'Sortierreihenfolge') {
            if (selectedOptionsTemp.value.length > 0) {
                selected.Sortierreihenfolge = [...selectedOptionsTemp.value]; 
            } else {
                delete selected.Sortierreihenfolge; 
            }
        } else {
            if (selectedOptionsTemp.value.length > 0) {
                selected[currentModalTitle.value] = [...selectedOptionsTemp.value];
            } else {
                delete selected[currentModalTitle.value];
            }
        }
      } else { 
          if (currentModalTitle.value === 'Aggregationsfunktionen') {
              if (!selected.Aggregationsfunktionen || selectedOptionsTemp.value.length === 0) {
                  delete selected.Filterparameter;
              }
          } else if (currentModalTitle.value === 'Aggregationsfilter') {
              if (!selected.Aggregationsfilter || (!selectedHavingOperator.value && selectedHavingValue.value === null)) {
                  delete selected.Gruppenbedingung;
              }
          } else if (currentModalTitle.value === 'Sortierspalte') {
              if (!selected.Sortierspalte || !selectedColumnForParam.value) {
                  delete selected.Sortierkriterium;
              }
          }
      }
      showModal.value = false;
    };
    
    const selectAll = () => {
      if (currentModalTitle.value === 'Datentabellen') {
        return; 
      } else if (currentModalTitle.value === 'Daten') {
        selectedOptionsTemp.value = allColumnsForSelection.value.map(col => col.fullName);
      } else {
        selectedOptionsTemp.value = modalOptions.value.map(option => option.fullName || option);
      }
    };

    const clearAll = () => {
      selectedOptionsTemp.value = [];
      selectedColumnForParam.value = null;
      searchParamValue.value = '';
      selectedHavingOperator.value = null;
      selectedHavingValue.value = null;
    };

    const toggleChart = (type) => {
      chartType.value = type;
    };

    const addSelectColumn = (columnFullName) => {
      console.warn("addSelectColumn was called, but is no longer directly available via the UI.");
    };

    const cancelAllSelections = () => {
      for (const key in selected) delete selected[key];
      chartType.value = null;
      queryResult.value = null; 
      selectedTables.value = []; 
      selectedColumns.value = []; 
      selectedColumnForParam.value = null;
      searchParamValue.value = '';
      selectedHavingOperator.value = null;
      selectedHavingValue.value = null;
    };

    const confirmSelections = () => {
      if (selectedTables.value.length === 0) {
          internalErrorHandler({ title: "Fehler", message: "Bitte wählen Sie zuerst eine Datentabelle aus." });
          return;
      }
      fetchDataFromBackend();

    };

    const cancelNamePrompt = () => {
      newSearchName.value = '';
      showNamePrompt.value = false;
    };

const confirmNamePrompt = async () => {
  if (newSearchName.value.trim()) {
    recentSearches.value.unshift(newSearchName.value.trim());
    recentSearches.value = recentSearches.value.slice(0, 10);
    newSearchName.value = '';
    showNamePrompt.value = false;

  await fetchDataFromBackend();
  } else {
    internalErrorHandler({
      title: 'Fehler',
      message: 'Bitte geben Sie einen Namen für die Suche ein.'
    });
  }
};


    const fetchTablesAndColumns = async () => {
        loadingTables.value = true;
        try {
            const response = await call({
                method: "get",
                url: `/api/tool/connector/${connectionId.value}/tables`,
            });
            
            if (response.data && typeof response.data === 'object' && response.data !== null) {
                tables.value = Object.entries(response.data).map(([tableName, columns]) => ({
                    tableName: tableName,
                    columns: columns.map(colObj => ({ fullName: `${tableName}.${colObj.column_name}`, ...colObj }))
                }));
                
                availableTables.value = Object.keys(response.data);
                for (const key in availableColumnsPerTable) delete availableColumnsPerTable[key]; 
                Object.entries(response.data).forEach(([table, columns]) => {
                  availableColumnsPerTable[table] = columns.map(colObj => colObj.column_name);
                });

            } else {
                console.warn("Unexpected format for table data:", response.data);
                tables.value = [];
                availableTables.value = [];
                for (const key in availableColumnsPerTable) delete availableColumnsPerTable[key];
            }

        } catch (error) {
            errorHandler(error);
            tables.value = [];
            availableTables.value = [];
            for (const key in availableColumnsPerTable) delete availableColumnsPerTable[key];
        } finally {
            loadingTables.value = false;
        }
    };

    const fetchDataFromBackend = async () => {
        if (selectedTables.value.length === 0) {
            internalErrorHandler({ title: "Fehler", message: "Bitte wählen Sie zuerst eine Datentabelle aus." });
            return;
        }

        let selectColumnsByTable = {};
        if (selected.Daten && selected.Daten.length > 0) {
            selected.Daten.forEach(fullName => {
                const [tableName, columnName] = fullName.split('.');
                if (!selectColumnsByTable[tableName]) {
                    selectColumnsByTable[tableName] = [];
                }
                selectColumnsByTable[tableName].push(columnName);
            });
        } else {
            selectColumnsByTable[selectedTables.value[0]] = ["*"];
        }

        let apiRequestPayload = {
            select: Object.entries(selectColumnsByTable).map(([table, cols]) => ({ [table]: cols })),
            from: selectedTables.value,
            where: {},
            aggregate: {},
            group: {},
            having: {},
            order: {}
        };

        if (selected.Suchparameter && selected.Suchparameter.options && selected.Suchparameter.options.length > 0 && selected.Suchparameter.column) {
            const selectedParam = selected.Suchparameter.options[0];
            let value = selected.Suchparameter.value;
            const [tableForParam, columnForParam] = selected.Suchparameter.column.split('.'); 

            let operator = '=';
            if (selectedParam.includes('Genau gleich')) operator = '=';
            else if (selectedParam.includes('Weniger als')) operator = '<';
            else if (selectedParam.includes('Weniger oder gleich')) operator = '<=';
            else if (selectedParam.includes('Größer als')) operator = '>';
            else if (selectedParam.includes('Größer oder gleich')) operator = '>=';
            else if (selectedParam.includes('Ungleich')) operator = '!=';
            else if (selectedParam.includes('Enthält Text')) {
              operator = 'LIKE';
              if (value && !value.startsWith('%') && !value.endsWith('%')) {
                value = `%${value}%`;
                }
            }

            if (selected.Suchparameter.compareType === 'column' && selected.Suchparameter.compareColumn) {
              const [table2, column2] = selected.Suchparameter.compareColumn.split('.');
              apiRequestPayload.where = {
                operator: operator,
                operand1: { table: tableForParam, column: columnForParam },
                operand2: { table: table2, column: column2 }
              };
              console.log('WHERE: Comparing columns:', apiRequestPayload.where);
            } else {
              apiRequestPayload.where = {
                operator: operator,
                operand1: { table: tableForParam, column: columnForParam },
                value: value
              };
              console.log('WHERE: Comparing with value:', apiRequestPayload.where);
            }
        }

        if (selected.Aggregationsfunktionen && selected.Aggregationsfunktionen.column && selected.Aggregationsfunktionen.type) {
            const [aggTable, aggColumn] = selected.Aggregationsfunktionen.column.split('.');
            const aggFunctionMap = {
                'durchschnitt': 'AVG',
                'summe': 'SUM',
                'minimum': 'MIN',
                'maximum': 'MAX',
                'anzahl': 'COUNT'
            };
            let aggType = aggFunctionMap[selected.Aggregationsfunktionen.type] || selected.Aggregationsfunktionen.type.toUpperCase();

            apiRequestPayload.aggregate = { type: aggType, selection: { table: aggTable, column: aggColumn } };
        }

        if (selected.Gruppierung && selected.Gruppierung.column) {
            const [groupTable, groupByColumn] = selected.Gruppierung.column.split('.');
            apiRequestPayload.group = { table: groupTable, column: groupByColumn };
            
            let targetSelectObject = apiRequestPayload.select.find(item => Object.keys(item)[0] === groupTable);

            if (targetSelectObject) {
                let columnsForTable = targetSelectObject[groupTable];

                if (columnsForTable[0] === "*") { 
                    const aggColumnFullName = selected.Aggregationsfunktionen && selected.Aggregationsfunktionen.column;
                    const [aggTable, aggColumnName] = aggColumnFullName ? aggColumnFullName.split('.') : [null, null];

                    if (aggColumnName && aggTable === groupTable && aggColumnName !== groupByColumn) {
                        targetSelectObject[groupTable] = [groupByColumn, aggColumnName];
                    } else {
                        targetSelectObject[groupTable] = [groupByColumn];
                    }
                } else if (!columnsForTable.includes(groupByColumn)) {
                    columnsForTable.push(groupByColumn);
                }
            } else {
                internalErrorHandler({ title: "Fehler", message: "Die Gruppierungsspalte gehört zu einer nicht ausgewählten Tabelle." });
                return;
            }
        }


        if (selected.Aggregationsfilter && selected.Aggregationsfilter.operator && selected.Aggregationsfilter.value !== null) {
            if (selected.Aggregationsfunktionen && selected.Aggregationsfunktionen.type && selected.Gruppierung && selected.Gruppierung.column) {
                const [aggTable, aggColumn] = selected.Aggregationsfunktionen.column.split('.');
                const aggFunctionMap = {
                    'durchschnitt': 'AVG',
                    'summe': 'SUM',
                    'minimum': 'MIN',
                    'maximum': 'MAX',
                    'anzahl': 'COUNT'
                };
                let aggTypeForHaving = aggFunctionMap[selected.Aggregationsfunktionen.type] || selected.Aggregationsfunktionen.type.toUpperCase();

                apiRequestPayload.having = {
                    operator: selected.Aggregationsfilter.operator,
                    value: selected.Aggregationsfilter.value,
                    aggregate: {
                        type: aggTypeForHaving,
                        column: aggColumn 
                    }
                };
            } else {
                internalErrorHandler({ title: "Hinweis", message: "Eine Aggregationsfilterung (HAVING) erfordert eine vorherige Aggregationsfunktion und Gruppierung." });
                return; 
            }
        }

        if (selected.Sortierspalte && selected.Sortierspalte.column &&
            selected.Sortierreihenfolge && selected.Sortierreihenfolge.length > 0) {
            
            const [orderByTable, orderByColumn] = selected.Sortierspalte.column.split('.');
            const selectedOrder = selected.Sortierreihenfolge[0];
            let direction = '';
            if (selectedOrder.includes('Aufsteigend')) direction = 'ASC';
            else if (selectedOrder.includes('Absteigend')) direction = 'DESC';

            if (direction && orderByColumn) {
                apiRequestPayload.order = {
                    selection: { table: orderByTable, column: orderByColumn },
                    direction: direction
                };
            }
        }

        console.log("Final API Request Payload:", apiRequestPayload);

        try {
            const response = await call({
                method: "post",
                url: `/api/tool/connector/build/${connectionId.value}`,
                data: apiRequestPayload
            });

            if (response.data && Array.isArray(response.data)) {
                if (response.data.length > 0) {
                    queryResult.value = response.data;
                    successHandler("Abfrage erfolgreich ausgeführt!");
                } else {
                    queryResult.value = [];
                    internalErrorHandler({ title: "Info", message: "Abfrage erfolgreich, aber keine Ergebnisse gefunden." });
                }
            } else if (response.data && typeof response.data[0] === "string" && response.data[0].startsWith("Error:")) {
                let err = {};
                err.title = "Abfragefehler";
                err.message = response.data[0];
                internalErrorHandler(err);
                queryResult.value = { error: err.message };
            } else {
                 queryResult.value = { error: "Unerwartetes Datenformat vom Server bei finaler Abfrage." };
            }
        } catch (error) {
            if (error.response && error.response.status === 422 && error.response.data && error.response.data.error) {
                let err = {};
                err.title = error.response.statusText;
                err.message = error.response.data.error;
                internalErrorHandler(err);
                queryResult.value = { error: err.message };
            } else {
                errorHandler(error); 
                queryResult.value = { error: error.message || "Unbekannter Fehler bei der Abfrage." };
            }
        }
    };

    onMounted(async () => {
      await fetchTablesAndColumns();
      await fetchSavedQueries();
    });

    return {
      selected, 
      selectedOptionsTemp,
      showModal,
      currentModalTitle,
      displayModalTitle,
      modalOptions,
      chartType,
      showNamePrompt,
      newSearchName,
      savedQueries,
      recentSearches,
      fetchSavedQueries,
      saveCurrentQuery,
      openSavedQuery,
      filters,
      openSaveDialog,
      confirmSaveDialog,
      showLoadDialog,
      selectedSavedQuery,
      openSavedQuery,
      loadSavedQuery,
      saveQueryName,
      showSaveDialog,
      
      queryResult,
      showDiagramSettings,
      showChart,
      diagramChartType,
      diagramSettings,
      diagramTypeOptions,
      tableColumns,
      yAxisOptions,
      chartSeries,
      axisLabelX,
      axisLabelY,
      chartCaption,
      barHeight,
      colorForIndex,
      linePointObjects,
      lineSegments,
      pieSegments,
      piePercent,
      openDiagramSettings,
      applyDiagramSettings,


      tableHeaders, 
      
      tables, 
      loadingTables,
      availableTables,
      availableColumnsPerTable,
      allColumnsForSelection,
      selectedTables, 
      selectedColumns, 

      selectedColumnForParam,
      searchParamValue,
      selectedHavingOperator,
      selectedHavingValue,

      dataSourceButtons,
      sortGroupButtons,
      chartTypes,

      openModal,
      closeModal,
      selectAll,
      clearAll,
      toggleChart,
      addSelectColumn, 
      cancelAllSelections,
      confirmSelections,
      cancelNamePrompt,
      confirmNamePrompt,
      fetchDataFromBackend,
      deleteSavedQuery,
      isMultiSelectModal 
    };
  }
};
</script>

<style scoped>
pre {
    background-color: #f5f5f5;
    padding: 15px;
    border-radius: 5px;
    overflow-x: auto;
}

/* Style for the thick black separator line */
.black-divider {
  border-width: 2px !important; /* Thickness of the line */
  border-color: black !important; /* Color of the line */
}

/* CSS to prevent text from being cut off in v-card-title elements, especially in the sidebar */
/* This targets v-card-titles specifically within the navigation drawers */
.v-navigation-drawer .v-card-title {
  white-space: normal !important; 
  word-break: normal !important;   
  min-height: auto !important;     
  display: block !important;       
  line-height: 1.2 !important;     
  min-width: 0;                    
  overflow: visible !important;    
  padding: 8px 16px !important; 
}

/* Adjust font size for all card titles on smaller screens for better fit */
@media (max-width: 960px) { /* Vuetify's md breakpoint */
  .v-card-title.headline { /* Applies to the main content title "Abfrageergebnis" */
    font-size: 1.1rem !important; /* Slightly smaller font size */
    line-height: 1.3 !important;
  }
  .v-navigation-drawer .v-card-title { /* Targets sidebar card titles on smaller screens */
    font-size: 0.9rem !important; /* Even smaller font size for sidebar to fit more */
    line-height: 1.2 !important;
  }
}

/* Optional: If text in buttons is also cut off, you might need specific styles */
.v-btn {
  white-space: normal !important; 
  height: auto !important; 
  padding: 8px 16px !important; 
}

/* Additional styles for flexible table */
/* The v-main container is already d-flex flex-column and flex-grow-1 */

.v-card.flex-grow-1 {
  /* This makes the card fill the available height */
  display: flex;
  flex-direction: column;
}

.v-card-text.flex-grow-1 {
  /* This makes the v-card-text fill the remaining space in the card */
  flex-grow: 1; 
  display: flex; 
  flex-direction: column; 
}

.overflow-auto {
  /* This div will take the available space and scroll internally */
  overflow: auto; 
  flex-grow: 1; 
}

/* --- Chart styles --- */
.chartBox {
  width: 100%;
  border-radius: 14px;
  border: 1px solid #e4e7ef;
  padding: 16px;
  background: #fff;
}

.barRow {
  display: flex;
  align-items: flex-end;
  gap: 14px;
  height: 320px;
  padding: 10px;
  border-radius: 12px;
  background: #fafbff;
  border: 1px solid #edf0f7;
}
.barCol {
  display: flex;
  flex-direction: column;
  justify-content: flex-end;
  align-items: center;
  width: 120px;
  min-width: 90px;
}
.barValue { font-size: 0.9rem; font-weight: 800; color: #444; margin-bottom: 6px; }
.bar { width: 100%; border-radius: 10px 10px 4px 4px; opacity: 0.85; min-height: 6px; }
.barLabel {
  margin-top: 8px;
  font-size: 0.85rem;
  font-weight: 700;
  color: #555;
  text-align: center;
  word-break: break-word;
}

.lineSvg {
  width: 100%;
  height: 320px;
  border-radius: 12px;
  background: #fafbff;
  border: 1px solid #edf0f7;
}
.lineLabels { margin-top: 12px; display: flex; flex-wrap: wrap; gap: 10px; }
.lineLbl {
  background: #f3f6ff;
  border: 1px solid #e3e8ff;
  border-radius: 999px;
  padding: 6px 10px;
  font-size: 0.85rem;
  font-weight: 700;
  color: #4a5a78;
}

.pieWrap { display: flex; gap: 18px; align-items: center; flex-wrap: wrap; }
.pieSvg { width: 260px; height: 260px; }
.pieLegend { display: flex; flex-direction: column; gap: 8px; font-size: 0.9rem; color: #444; font-weight: 700; }

.legendDot {
  display: inline-block;
  width: 12px;
  height: 12px;
  border-radius: 999px;
  margin-right: 8px;
}
.legendRow { display: flex; flex-wrap: wrap; gap: 10px 16px; align-items: center; }
.legendItem { display: flex; align-items: center; gap: 8px; font-size: 0.9rem; color: #444; font-weight: 700; }

</style>
