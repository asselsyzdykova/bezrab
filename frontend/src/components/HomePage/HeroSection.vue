<template>
  <section class="hero">
    <h1>Find the perfect freelancer for your project</h1>
    <p>Browse top developers, designers and creators</p>

    <div class="search-box">
      <input type="text" placeholder="Search freelancers..." />
      <button>Search</button>
    </div>
  </section>
</template>

<script>
export default {
  name: 'HeroSection',
}
</script>

<style scoped>
.hero {
  background: #ece6ff;
  padding: 80px 400px;
  border-radius: 20px;
  text-align: center;
}

.search-box {
  margin-top: 30px;
  display: flex;
  justify-content: center;
  gap: 10px;
}

input {
  padding: 12px;
  width: 280px;
  border-radius: 10px;
  border: none;
}

button {
  padding: 12px 24px;
  background: #5b4b8a;
  color: white;
  border-radius: 10px;
  border: none;
}

@media (prefers-color-scheme: dark) {
  .hero {
    background: #18181b;
    color: #f4f4f5;
  }

  .hero h1 {
    color: #f4f4f5;
  }

  .hero p {
    color: #a1a1aa;
  }

  input {
    background: #27272a;
    color: #f4f4f5;
    border: 1px solid #3f3f46;
  }

  input::placeholder {
    color: #71717a;
  }

  input:focus {
    outline: none;
    border-color: #818cf8;
  }

  button {
    background: #6366f1;
    color: #fff;
  }

  button:hover {
    background: #4f46e5;
  }
}
</style>
