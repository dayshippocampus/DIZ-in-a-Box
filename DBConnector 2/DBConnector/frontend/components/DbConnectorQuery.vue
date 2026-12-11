<template>
  <v-app>

    <!--top bar-->
    <v-app-bar app color="rgb(252, 252, 255)">
      <v-toolbar-title>DIZ in a Box</v-toolbar-title>
      <v-btn icon @click="drawer = !drawer">
        <v-icon>mdi-menu</v-icon>
      </v-btn>
    </v-app-bar>


    <!--other Part des Frontends-->
    <v-main>
      <v-container>
        <h1>Inhalt der Hauptseite</h1>
      </v-container>
    </v-main>

    <!-- Sidebar -->
    <v-navigation-drawer
      v-model="drawer"
      location="right"
      temporary
      width="300"
      class="pa-5"
      color="rgb(132, 214, 91)"
    >
      <!-- Search field -->
      <v-text-field
        v-model="newSearchName"
        label="Gib den Namen der Suche ein"
        prepend-inner-icon="mdi-magnify"
        variant="outlined"
        hide-details
        dense
        class="mb-4"
      />

      <!-- recent searches -->
      <v-card class="mb-4" elevation="1" color="rgb(171, 192, 131)">
        <v-card-title class="d-flex justify-space-between align-center">
          <span>Zuletzt gesucht</span>

          <!--Hide searches-->
          <v-btn icon variant="text" @click="toggleRecentVisible">
            <v-icon>{{ recentVisible ? 'mdi-eye-off' : 'mdi-clock-time-four-outline' }}</v-icon>
          </v-btn>
        </v-card-title>

        <v-expand-transition>
          <v-card-text v-show="recentVisible"
          style="max-height: 200px; overflow-y: auto">
            <v-list density= "compact" >
              <v-list-item
                v-for="(Suchname, index) in filteredRecentSearches"
                :key="'last-' + index"
                class="d-flex align-center justify-space-between"
              >
                <v-btn
                  variant="text"
                  class="text-left flex-grow-1"
                  :class="{ 'bg-blue-lighten-5 text-primary': isActiveSearch(Suchname) }"
                  @click="setActiveSearch(Suchname)"
                 
                >
                  {{ Suchname }}
                </v-btn>
                
                <!-- From Recent Searches to MoveToFavorite-->
                <v-btn
                  icon
                  variant="text"
                  size="small"
                  :color="isFavorite(Suchname) ? 'yellow' : 'grey'"
                  @click.stop="moveToFavorite(Suchname)"                  
                >
                  <v-icon>mdi-star</v-icon>
                </v-btn>
              </v-list-item>
            </v-list>
          </v-card-text>
        </v-expand-transition>
      </v-card>

      <!-- Favoriten -->
      <v-card elevation="1" color="rgb(171,192,131)">
        <v-card-title class="d-flex justify-space-between align-center">
          <span>Favoriten</span>

          <!--Hide Favorites-->
          <v-btn icon variant="text" @click="toggleFavoritesVisible">
            <v-icon>{{ favoritesVisible ? 'mdi-eye-off' : 'mdi-star' }}</v-icon>
          </v-btn>
        </v-card-title>

        <v-expand-transition>
          <v-card-text v-show="favoritesVisible"
          style="max-height: 200px; overflow-y: auto">
            <v-list density="compact">
              <v-list-item
                v-for="(Favorit, index) in filteredFavorites"
                :key="'favorit-' + index"
              >
                <v-btn
                  class="text-left flex-grow-1 bg-blue-lighten-5 text-primary"
                  variant="text"
                  @click="setActiveSearch(Favorit)"
                >
                   {{ Favorit }}
                </v-btn>
                <v-btn
                  icon
                  @click.stop="moveToFavorite(Favorit)"
                  :color="isFavorite(Favorit)? 'yellow' : 'grey'"
                  variant="text"
                  size="small"
                >
                  <v-icon>mdi-star</v-icon>
                </v-btn>
              </v-list-item>
            </v-list>
          </v-card-text>
        </v-expand-transition>
      </v-card>
    </v-navigation-drawer>
  </v-app>
</template>

<script setup>
import { ref, computed } from 'vue'

const drawer = ref(false)
const newSearchName = ref('')
const recentSearches = ref(['Suchname 1', 'Suchname 2', 'Suchname 3'])
const favorites = ref(['Suchname 2'])
const activeSearchName = ref('')

const recentVisible = ref(true)
const favoritesVisible = ref(true)

function toggleRecentVisible() {
  recentVisible.value = !recentVisible.value
}
function toggleFavoritesVisible() {
  favoritesVisible.value = !favoritesVisible.value
}

/*Stars Functions*/
function moveToFavorite(Suchname) {
  const favIndex = favorites.value.indexOf(Suchname)
  if (favIndex === -1) {
    favorites.value.push(Suchname)
    const recentIndex = recentSearches.value.indexOf(Suchname)
    if (recentIndex !== -1) recentSearches.value.splice(recentIndex, 1)
  } else {
    favorites.value.splice(favIndex, 1)
    if (!recentSearches.value.includes(Suchname)) {
      recentSearches.value.unshift(Suchname)
    }
  }
}


function isFavorite(Suchname) {
  return favorites.value.includes(Suchname)
}
function isActiveSearch(Suchname) {
  return activeSearchName.value === Suchname
}
function setActiveSearch(Suchname) {
  activeSearchName.value = Suchname
}

/* Filter function for Search*/
const filteredRecentSearches = computed(() => {
  if (!newSearchName.value) return recentSearches.value
  return recentSearches.value.filter(name =>
    name.toLowerCase().includes(newSearchName.value.toLowerCase())
  )
})

const filteredFavorites = computed(() => {
  if (!newSearchName.value) return favorites.value
  return favorites.value.filter(name =>
    name.toLowerCase().includes(newSearchName.value.toLowerCase())
  )
})
</script>