<template>
  <div ref="container" class="crystal-bg"></div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue'
import * as THREE from 'three'
import { GLTFLoader } from 'three/examples/jsm/loaders/GLTFLoader.js'

const container = ref(null)

let scene, camera, renderer, crystal, frameId

const initScene = () => {
  if (!container.value) return

  scene = new THREE.Scene()

  const width = container.value.clientWidth
  const height = container.value.clientHeight

  camera = new THREE.PerspectiveCamera(45, width / height, 0.1, 1000)
  camera.position.set(0, 0, 4)

  renderer = new THREE.WebGLRenderer({
    alpha: true,
    antialias: true,
  })
  renderer.setSize(width, height)
  renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2))
  renderer.outputColorSpace = THREE.SRGBColorSpace

  container.value.appendChild(renderer.domElement)

  const ambientLight = new THREE.AmbientLight(0xffffff, 2.2)
  scene.add(ambientLight)

  const light1 = new THREE.DirectionalLight(0xffffff, 2)
  light1.position.set(3, 2, 4)
  scene.add(light1)

  const light2 = new THREE.DirectionalLight(0xffffff, 1.4)
  light2.position.set(-2, -1, 2)
  scene.add(light2)

  const loader = new GLTFLoader()

  loader.load(
    '/kristal.glb',
    (gltf) => {
      crystal = gltf.scene

      scene.add(crystal)

      const box = new THREE.Box3().setFromObject(crystal)
      const size = box.getSize(new THREE.Vector3())
      const center = box.getCenter(new THREE.Vector3())

      crystal.position.sub(center)

      const maxDim = Math.max(size.x, size.y, size.z)
      const scale = 1.8 / maxDim
      crystal.scale.setScalar(scale)

      crystal.rotation.z = -0.35
      crystal.rotation.x = 0.25
      crystal.rotation.y = 0.5

      crystal.position.x = -0.9
      crystal.position.y = -0.1

      crystal.traverse((child) => {
        if (child.isMesh && child.material) {
          child.material.transparent = true
          child.material.opacity = 0.92
        }
      })
    },
    undefined,
    (error) => {
      console.error('Crystal load error:', error)
    }
  )

  const animate = () => {
    frameId = requestAnimationFrame(animate)

    if (crystal) {
      crystal.rotation.y += 0.004
      crystal.rotation.z = -0.35 + Math.sin(Date.now() * 0.0012) * 0.03
      crystal.position.y = -0.1 + Math.sin(Date.now() * 0.0015) * 0.05
    }

    renderer.render(scene, camera)
  }

  animate()
}

const onResize = () => {
  if (!container.value || !camera || !renderer) return

  const width = container.value.clientWidth
  const height = container.value.clientHeight

  camera.aspect = width / height
  camera.updateProjectionMatrix()
  renderer.setSize(width, height)
}

onMounted(() => {
  initScene()
  window.addEventListener('resize', onResize)
})

onUnmounted(() => {
  window.removeEventListener('resize', onResize)

  if (frameId) cancelAnimationFrame(frameId)

  if (renderer) {
    renderer.dispose()
    if (renderer.domElement && container.value?.contains(renderer.domElement)) {
      container.value.removeChild(renderer.domElement)
    }
  }

  scene = null
  camera = null
  renderer = null
  crystal = null
})
</script>

<style scoped>
.crystal-bg {
  position: absolute;
  left: 100px;
  top: -150px;
  width: 1000px;
  height: 800px;
  pointer-events: none;
  opacity: 0.4;
  z-index: 0;
  filter: blur(0.2px);
}

@media (max-width: 900px) {
  .crystal-bg {
    width: 1000px;
    height: 800px;
    left: -100px;
    top: -120px;
    opacity: 0.35;
  }
}
</style>
