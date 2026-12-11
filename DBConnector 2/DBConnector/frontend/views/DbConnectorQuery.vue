<template>
  <v-container class="mt-5">
    <v-card class="mx-auto">
      <!-- Connection Info -->
      <v-card class="my-5 mx-5">
        <v-card-text>
          <p style="font-size: 1.25rem; line-height: 1.5">
            <strong>{{ connection.description }}</strong>
          </p>
          <p style="font-size: 1.25rem; line-height: 1.5">
            <strong>{{ t("db_connector.query.dbname") }}</strong> {{ connection.db_name }}
          </p>
          <v-divider class="mt-5 mb-5"></v-divider>
          <p style="font-size: 1.1rem">
            <strong>IP:Port</strong> {{ connection.ip }}:{{ connection.port }}
          </p>
          <p style="font-size: 1.1rem">
            <strong>{{ t("db_connector.query.user") }}</strong> {{ connection.db_user }}
          </p>
        </v-card-text>
      </v-card>

      <v-card-text>
        <!-- Tables loading -->
        <v-row v-if="loadingTables" justify="center" class="my-5">
          <v-progress-circular indeterminate color="primary" size="120" />
        </v-row>

        <!-- DB Structure -->
        <v-row v-else class="my-5">
          <v-col cols="3" v-for="(table, i) in tables" :key="i">
            <v-card height="400">
              <v-card-title class="text-h6 bg-grey-lighten-5">
                {{ table.name }}
              </v-card-title>

              <v-card-text style="max-height: 83%; overflow-y: auto">
                <div v-for="(column, ci) in table.columns" :key="`c${ci}`">
                  <v-list-item>
                    <v-list-item-title>
                      {{ column.column_name }}
                    </v-list-item-title>
                  </v-list-item>
                  <v-divider />
                </div>
              </v-card-text>
            </v-card>
          </v-col>
        </v-row>

        <v-divider></v-divider>

        <!-- Query editor -->
        <v-row v-if="!loadingTables">
          <v-col>
            <v-container>
              <v-textarea
                clearable
                clear-icon="mdi-close-circle"
                label="Query"
                v-model="query"
                variant="underlined"
              />
            </v-container>
          </v-col>
        </v-row>

        <!-- Buttons row -->
        <v-col>
          <v-row class="align-center">
            <v-btn @click="back" color="blue-grey" class="text-white">
              {{ t("db_connector.general.back") }}
            </v-btn>

            <v-spacer></v-spacer>

            <v-btn class="mr-3" color="primary" variant="flat" @click="clearEditor">
              LÖSCHEN
            </v-btn>

            <v-btn class="mr-3" color="primary" variant="flat" :disabled="!query" @click="openSaveModal">
              SPEICHERN
            </v-btn>

            <v-btn class="mr-3" color="primary" variant="flat" @click="openSavedQueriesModal">
              GESPEICHERTE ABFRAGEN
            </v-btn>

            <v-btn @click="downloadCSV()" :disabled="!query" class="mr-3" color="primary" variant="flat">
              {{ t("db_connector.query.export") }}
            </v-btn>

            <v-btn @click="sendQuery()" color="primary" variant="flat">
              {{ t("db_connector.query.execute") }}
            </v-btn>
          </v-row>
        </v-col>
      </v-card-text>
    </v-card>

    <!-- TABLE RESULT -->
    <div v-if="data_received && !showChart" ref="tableCard" class="mx-auto mt-10">
      <v-card>
        <v-card-text>
          <p class="display-1 text--primary">
            {{ t("db_connector.query.output") }}
          </p>

          <v-data-table
            :headers="headers.items"
            :items="query_items.items"
            :fixed-header="true"
            :search="search"
            :mobile-breakpoint="0"
            :footer-props="{ 'items-per-page-text': t('global.items_per_page_text') }"
          />

          <!-- DIAGRAM BUTTON -->
          <div class="mt-5">
            <v-btn color="primary" variant="flat" @click="openDiagramSettings">
              DIAGRAMM ANZEIGEN
            </v-btn>
          </div>
        </v-card-text>
      </v-card>
    </div>

    <!-- CHART VIEW -->
    <div v-if="showChart" class="mx-auto mt-10">
      <v-card>
        <v-card-text>
          <div style="font-size:1.25rem; font-weight:700; margin-bottom:.6rem;">
            Diagramm
          </div>

          <!-- info sumbu -->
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

          <!-- Caption -->
          <div class="mb-4" style="color:#555">
            <div style="font-weight:800">{{ chartCaption }}</div>
          </div>

          <!-- switch chart type -->
          <div style="font-weight:700; margin-bottom:.3rem;">Diagrammtyp auswählen</div>
          <v-radio-group v-model="chartType" inline>
            <v-radio label="Balkendiagramm" value="bar" />
            <v-radio label="Liniendiagramm" value="line" />
            <v-radio label="Kreisdiagramm" value="pie" />
          </v-radio-group>

          <v-divider class="my-4" />

          <div v-if="chartSeries.labels.length === 0" style="color:#777">
            Keine Daten für Diagramm. Bitte Diagramm-Einstellungen prüfen.
          </div>

          <!-- BAR -->
          <div v-else-if="chartType === 'bar'" class="chartBox">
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
          <div v-else-if="chartType === 'line'" class="chartBox">
            <svg class="lineSvg" viewBox="0 0 1000 300" preserveAspectRatio="none">
              <line
                v-for="(s, i) in lineSegments"
                :key="`seg-${i}`"
                :x1="s.x1"
                :y1="s.y1"
                :x2="s.x2"
                :y2="s.y2"
                :stroke="s.color"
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

          <!-- legend umum untuk bar/line -->
          <div v-if="chartType !== 'pie' && chartSeries.labels.length" class="legendRow mt-4">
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

    <!-- SAVE QUERY MODAL -->
    <v-dialog v-model="showSaveQueryModal" max-width="700">
      <v-card>
        <v-card-title class="text-h6">Abfrage speichern</v-card-title>
        <v-card-text>
          <div style="color:#666; margin-bottom:16px;">
            Nur der Text der SQL-Abfrage wird in der DIP-Systemdatenbank gespeichert.
            Klinische Daten bleiben in der externen Datenbank.
          </div>

          <v-text-field
            label="Name der Abfrage *"
            v-model="saveForm.name"
            variant="outlined"
            :error="saveTouched && !saveForm.name"
            :error-messages="saveTouched && !saveForm.name ? ['Name ist erforderlich'] : []"
          />

          <v-textarea
            label="Beschreibung"
            placeholder="(Noch nicht gespeichert im Backend – nur UI)"
            v-model="saveForm.description"
            variant="outlined"
            rows="3"
          />
        </v-card-text>

        <v-card-actions class="justify-end">
          <v-btn variant="outlined" @click="closeSaveModal">ABBRECHEN</v-btn>
          <v-btn color="primary" variant="flat" @click="saveQuery">SPEICHERN</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- SAVED QUERIES MODAL -->
    <v-dialog v-model="showSavedQueriesModal" max-width="900">
      <v-card>
        <v-card-title class="text-h6">Gespeicherte Abfrage</v-card-title>

        <v-card-text>
          <div class="statsRow">
            <div class="statBox">
              <div class="statLabel">Gesamt Abfrage</div>
              <div class="statValue">{{ savedQueries.length }}</div>
            </div>

            <div class="statBox">
              <div class="statLabel">Zuletzt gespeichert</div>
              <div class="statValue">{{ lastSavedDisplay }}</div>
            </div>
          </div>

          <v-divider class="my-4" />

          <div v-if="savedQueries.length === 0" style="color:#777;">
            Noch keine Abfragen gespeichert.
          </div>

          <div v-else>
            <div v-for="(sq, idx) in savedQueries" :key="`sq-${sq.id}`" class="savedCard">
              <div class="savedTop">
                <div style="font-weight:800;">{{ idx + 1 }}. {{ sq.name }}</div>

                <div class="savedActions">
                  <v-btn color="primary" variant="flat" size="small" @click="loadSavedQuery(sq)">
                    LADEN
                  </v-btn>

                  <v-btn
                    color="red"
                    variant="text"
                    size="small"
                    @click="deleteSavedQuery(sq.id)"
                    title="Löschen"
                  >
                    <v-icon icon="mdi-delete" />
                  </v-btn>
                </div>
              </div>

              <div class="savedQueryBox">
                <pre class="savedQueryText">{{ sq.query }}</pre>
              </div>

              <div class="savedMeta">
                <div>🗓️ Erstellt am {{ formatDateTime(sq.created_at) }}</div>
                <div class="mt-1">Gespeichert in : <strong>saved_queries</strong></div>
              </div>
            </div>
          </div>
        </v-card-text>

        <v-card-actions class="justify-end">
          <v-btn color="primary" variant="flat" @click="showSavedQueriesModal = false">
            ZURÜCK ZUM EDITOR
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
            v-model="chartSettings.x"
            variant="outlined"
            placeholder="Spalte auswählen"
          />

          <v-select
            class="mt-3"
            label="Y-Achse (Wert)"
            :items="yAxisOptions"
            v-model="chartSettings.y"
            variant="outlined"
            placeholder="Spalte auswählen"
            hint="Tipp: Wähle 'Anzahl (Count)' wenn Y keine numerische Spalte ist."
            persistent-hint
          />

          <v-select
            class="mt-3"
            label="Diagrammtyp"
            :items="diagramTypeOptions"
            v-model="chartSettings.type"
            variant="outlined"
          />
        </v-card-text>

        <v-card-actions class="justify-end">
          <v-btn variant="outlined" @click="showDiagramSettings = false">ABBRECHEN</v-btn>
          <v-btn color="primary" variant="flat" @click="applyDiagramSettings">ANZEIGEN</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </v-container>
</template>

<script>
import { onMounted, reactive, ref, watch, nextTick, computed } from "vue"
import { useI18n } from "vue-i18n"
import { call } from "@/composables/useCall"
import { errorHandler, internalErrorHandler } from "@/composables/useAlert"
import { useRoute, useRouter } from "vue-router"

export default {
  setup() {
    const { t } = useI18n({})
    const route = useRoute()
    const router = useRouter()

    const connection = ref({})
    const database = ref([])
    const query = ref("")
    const data_received = ref(false)
    const query_items = reactive({ items: [] })
    const headers = reactive({ items: [] })
    const loading = ref(true)
    const search = ref("")
    const tables = ref([])
    const tableCard = ref(null)
    const loadingTables = ref(true)

    // ===== Saved Queries (BACKEND) =====
    const showSavedQueriesModal = ref(false)
    const showSaveQueryModal = ref(false)
    const saveTouched = ref(false)

    const saveForm = reactive({
      name: "",
      description: "", // UI only (backend belum simpan)
    })

    const savedQueries = ref([])
    const lastSavedAt = ref(null)

    const formatDateTime = (iso) => {
      try {
        const d = new Date(iso)
        return d.toLocaleString("de-DE")
      } catch {
        return iso
      }
    }

    const lastSavedDisplay = computed(() => {
      if (!lastSavedAt.value) return "-"
      return formatDateTime(lastSavedAt.value)
    })

    const fetchSavedQueries = () => {
      const db = connection.value?.db_name
      if (!db) return Promise.resolve()

      return call({
        method: "get",
        url: `/api/tool/connector/queries/${db}`,
      })
        .then((res) => {
          savedQueries.value = res.data || []
          const newest = savedQueries.value
            .map((x) => x.created_at)
            .filter(Boolean)
            .sort()
            .slice(-1)[0]
          lastSavedAt.value = newest || null
        })
        .catch((err) => errorHandler(err))
    }

    const openSavedQueriesModal = () => {
      showSavedQueriesModal.value = true
      if (!connection.value?.db_name) {
        return getConnection().then(() => fetchSavedQueries())
      }
      return fetchSavedQueries()
    }

    const openSaveModal = () => {
      saveTouched.value = false
      saveForm.name = ""
      saveForm.description = ""
      showSaveQueryModal.value = true
    }

    const closeSaveModal = () => {
      showSaveQueryModal.value = false
      saveTouched.value = false
    }

    const saveQuery = () => {
      saveTouched.value = true
      if (!saveForm.name) return
      if (!query.value) {
        errorHandler("Query ist leer.")
        return
      }

      const db = connection.value?.db_name
      if (!db) {
        errorHandler("DB-Name fehlt (connection.db_name).")
        return
      }

      return call({
        method: "post",
        url: `/api/tool/connector/queries/${db}`,
        data: {
          name: saveForm.name,
          query: query.value,
          is_favorite: 0,
        },
      })
        .then(() => fetchSavedQueries())
        .then(() => {
          showSaveQueryModal.value = false
        })
        .catch((err) => errorHandler(err))
    }

    const deleteSavedQuery = (id) => {
      return call({
        method: "delete",
        url: `/api/tool/connector/queries/${id}`,
      })
        .then(() => fetchSavedQueries())
        .catch((err) => errorHandler(err))
    }

    const loadSavedQuery = (sq) => {
      query.value = sq.query
      showSavedQueriesModal.value = false
      showChart.value = false
    }

    // ===== Diagram state =====
    const showDiagramSettings = ref(false)
    const showChart = ref(false)
    const chartType = ref("bar")

    const chartSettings = reactive({
      x: "",
      y: "__count__",
      type: "bar",
    })

    const diagramTypeOptions = [
      { title: "Balkendiagramm", value: "bar" },
      { title: "Liniendiagramm", value: "line" },
      { title: "Kreisdiagramm", value: "pie" },
    ]

    const tableColumns = computed(() => {
      if (!query_items.items?.length) return []
      return Object.keys(query_items.items[0] || {})
    })

    const isNumericColumn = (col) => {
      if (!query_items.items?.length) return false
      let hasNumeric = false
      for (const row of query_items.items) {
        const v = row[col]
        if (v === null || v === undefined || v === "") continue
        const n = Number(v)
        if (!Number.isNaN(n) && Number.isFinite(n)) hasNumeric = true
        else return false
      }
      return hasNumeric
    }

    const yAxisOptions = computed(() => {
      const cols = tableColumns.value.map((c) => ({
        title: c + (isNumericColumn(c) ? " (numeric)" : ""),
        value: c,
      }))
      return [{ title: "Anzahl (Count)", value: "__count__" }, ...cols]
    })

    const chartSeries = computed(() => {
      const items = query_items.items || []
      if (!items.length) return { labels: [], values: [] }
      if (!chartSettings.x) return { labels: [], values: [] }

      const xCol = chartSettings.x
      const yCol = chartSettings.y
      const map = new Map()

      for (const row of items) {
        const rawX = row[xCol]
        const xVal = rawX === null || rawX === undefined || rawX === "" ? "NULL" : String(rawX)
        if (!map.has(xVal)) map.set(xVal, 0)

        if (yCol === "__count__") {
          map.set(xVal, map.get(xVal) + 1)
          continue
        }

        const yRaw = row[yCol]
        const yNum = Number(yRaw)
        if (yRaw === null || yRaw === undefined || yRaw === "" || Number.isNaN(yNum)) {
          map.set(xVal, map.get(xVal) + 1)
        } else {
          map.set(xVal, map.get(xVal) + yNum)
        }
      }

      const labels = Array.from(map.keys())
      const values = labels.map((l) => map.get(l))
      return { labels, values }
    })

    const axisLabelX = computed(() => chartSettings.x || "-")
    const axisLabelY = computed(() => (chartSettings.y === "__count__" ? "Anzahl (Count)" : chartSettings.y || "-"))

    const seriesPalette = [
      "#3b82f6", "#22c55e", "#f97316", "#a855f7",
      "#ef4444", "#14b8a6", "#eab308", "#64748b",
    ]
    const colorForIndex = (i) => seriesPalette[i % seriesPalette.length]

    const aggregationLabel = computed(() => {
      if (chartSettings.y === "__count__") return "Anzahl (Count)"
      return `Summe von ${chartSettings.y}`
    })
    const chartCaption = computed(() => `Das Diagramm zeigt ${aggregationLabel.value} gruppiert nach ${axisLabelX.value}.`)

    const maxValue = computed(() => Math.max(...(chartSeries.value.values || [0]), 1))
    const barHeight = (v) => (Number(v) / maxValue.value) * 100

    const linePointObjects = computed(() => {
      const { labels, values } = chartSeries.value
      if (!values.length) return []
      const max = Math.max(...values, 1)
      const stepX = values.length === 1 ? 0 : 1000 / (values.length - 1)

      return values.map((v, i) => {
        const x = i * stepX
        const y = 280 - (v / max) * 260
        return { x, y, label: labels[i], value: v }
      })
    })

    const lineSegments = computed(() => {
      const pts = linePointObjects.value
      if (!pts || pts.length < 2) return []
      return pts.slice(0, -1).map((p, i) => ({
        x1: p.x,
        y1: p.y,
        x2: pts[i + 1].x,
        y2: pts[i + 1].y,
        color: colorForIndex(i),
      }))
    })

    const pieTotal = computed(() => chartSeries.value.values.reduce((a, b) => a + b, 0))
    const piePercent = (v) => {
      const total = pieTotal.value || 1
      return Math.round((v / total) * 100)
    }

    const polarToCartesian = (cx, cy, r, angle) => {
      const rad = ((angle - 90) * Math.PI) / 180.0
      return { x: cx + r * Math.cos(rad), y: cy + r * Math.sin(rad) }
    }

    const describeArc = (cx, cy, r, startAngle, endAngle) => {
      const start = polarToCartesian(cx, cy, r, endAngle)
      const end = polarToCartesian(cx, cy, r, startAngle)
      const largeArcFlag = endAngle - startAngle <= 180 ? "0" : "1"
      return ["M", start.x, start.y, "A", r, r, 0, largeArcFlag, 0, end.x, end.y, "L", cx, cy, "Z"].join(" ")
    }

    const pieSegments = computed(() => {
      const { labels, values } = chartSeries.value
      if (!values.length) return []
      const total = values.reduce((a, b) => a + b, 0) || 1
      let start = 0

      return values.map((v, idx) => {
        const angle = (v / total) * 360
        const end = start + angle
        const d = describeArc(100, 100, 80, start, end)
        const seg = { d, fill: colorForIndex(idx), label: labels[idx], value: v }
        start = end
        return seg
      })
    })

    // ===== API calls (existing) =====
    const getConnection = () => {
      return call({
        method: "get",
        url: `/api/tool/connector/${route.params.id}`,
      })
        .then((response) => {
          connection.value = response.data
        })
        .catch((error) => {
          errorHandler(error)
        })
    }

    const getDatabaseStructure = () => {
      loadingTables.value = true
      call({
        method: "get",
        url: `/api/tool/connector/${route.params.id}/tables`,
      })
        .then((response) => {
          tables.value = []
          Object.keys(response.data).forEach((key) => {
            tables.value.push({ name: key, columns: response.data[key] })
          })
        })
        .catch((error) => {
          if (error.response?.data === "Failed to connect to database.") {
            let err = []
            err.title = error.response.statusText
            err.message = error.response.data
            internalErrorHandler(err)
          } else {
            errorHandler(error)
          }
        })
        .finally(() => {
          loadingTables.value = false
        })
    }

    const sendQuery = () => {
      data_received.value = false
      headers.items = []
      showChart.value = false

      call({
        method: "post",
        url: `/api/tool/connector/query/${route.params.id}`,
        data: { query: query.value },
      })
        .then((response) => {
          if (typeof response.data?.[0] === "string") {
            errorHandler(response.data[0])
            return
          }
          query_items.items = response.data

          if (!query_items.items.length) {
            data_received.value = true
            return
          }

          Object.keys(query_items.items[0]).forEach((key) => {
            headers.items.push({ title: key, key: key, class: "fw-bold" })
          })
          data_received.value = true
        })
        .catch((error) => errorHandler(error))
    }

    const downloadCSV = () => {
      call({
        url: `/api/tool/connector/csv/${route.params.id}`,
        method: "post",
        data: { query: query.value },
        responseType: "blob",
      })
        .then((response) => {
          const blob = new Blob([response.data], { type: "text/csv" })
          const link = document.createElement("a")
          link.href = URL.createObjectURL(blob)
          link.download = `${connection.value.db_name}_query`
          link.click()
          URL.revokeObjectURL(link.href)
        })
        .catch((error) => errorHandler(error))
    }

    const back = () => router.go(-1)

    const clearEditor = () => {
      query.value = ""
      data_received.value = false
      query_items.items = []
      headers.items = []
      showChart.value = false
    }

    const openDiagramSettings = () => {
      if (!query_items.items?.length) {
        errorHandler("Keine Daten vorhanden. Bitte zuerst eine Abfrage ausführen.")
        return
      }
      if (!chartSettings.x && tableColumns.value.length) {
        chartSettings.x = tableColumns.value[0]
      }
      showDiagramSettings.value = true
    }

    const applyDiagramSettings = () => {
      if (!chartSettings.x) {
        errorHandler("Bitte X-Achse auswählen.")
        return
      }
      chartType.value = chartSettings.type
      showDiagramSettings.value = false
      showChart.value = true
    }

    onMounted(() => {
      getConnection()
      getDatabaseStructure()
    })

    watch(data_received, async (newVal) => {
      if (newVal) {
        await nextTick()
        if (tableCard.value) {
          tableCard.value.scrollIntoView({ behavior: "smooth", block: "start" })
        }
      }
    })

    return {
      // state
      connection,
      database,
      tables,
      query,
      data_received,
      query_items,
      headers,
      loading,
      search,
      tableCard,
      loadingTables,

      // saved queries
      showSavedQueriesModal,
      showSaveQueryModal,
      saveForm,
      saveTouched,
      savedQueries,
      lastSavedDisplay,
      formatDateTime,
      openSaveModal,
      closeSaveModal,
      saveQuery,
      openSavedQueriesModal,
      fetchSavedQueries,
      loadSavedQuery,
      deleteSavedQuery,

      // diagram
      showDiagramSettings,
      chartSettings,
      diagramTypeOptions,
      tableColumns,
      yAxisOptions,
      showChart,
      chartType,
      chartSeries,
      axisLabelX,
      axisLabelY,
      chartCaption,

      // chart helpers
      barHeight,
      linePointObjects,
      lineSegments,
      pieSegments,
      piePercent,
      colorForIndex,

      // methods
      back,
      clearEditor,
      downloadCSV,
      sendQuery,
      openDiagramSettings,
      applyDiagramSettings,
      t,
    }
  },
}
</script>

<style scoped>
/* --- Saved queries modal UI --- */
.statsRow { display: flex; gap: 16px; }
.statBox {
  flex: 1;
  border: 1px solid #d6dbe6;
  border-radius: 10px;
  padding: 12px 14px;
  background: #f6f9ff;
}
.statLabel { color: #5b6b86; font-weight: 700; font-size: 0.9rem; }
.statValue { font-weight: 900; font-size: 1.1rem; margin-top: 4px; }

.savedCard {
  border: 1px solid #d6dbe6;
  border-radius: 12px;
  padding: 14px;
  margin-bottom: 14px;
  background: #fff;
}
.savedTop { display: flex; align-items: center; justify-content: space-between; }
.savedActions { display: flex; gap: 8px; align-items: center; }
.savedQueryBox {
  margin-top: 10px;
  border-radius: 12px;
  border: 1px solid #333;
  background: #0b0b0b;
  padding: 12px;
}
.savedQueryText {
  margin: 0;
  color: #27d158;
  font-weight: 800;
  font-size: 0.95rem;
  white-space: pre-wrap;
}
.savedMeta { margin-top: 10px; color: #555; font-size: 0.9rem; }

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

td { cursor: pointer !important; }
</style>
