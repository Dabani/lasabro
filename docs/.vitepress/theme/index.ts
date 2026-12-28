import DefaultTheme from 'vitepress/theme'
import FeatureGrid from './components/FeatureGrid.vue'
import './custom.css'

export default {
  extends: DefaultTheme,
  enhanceApp({ app }) {
    app.component('FeatureGrid', FeatureGrid)
  },
}
