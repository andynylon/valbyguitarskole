import fs from "node:fs"
import path from "node:path"
import { pathToFileURL } from "node:url"

const root = process.cwd()
const contentPath = path.join(root, "src/data/content.json")
const defaultPath = path.join(root, "public/api/default-content.json")
const url = process.env.CONTENT_URL
const required = process.env.GITHUB_EVENT_NAME === "repository_dispatch"

function isContent(value) {
  return (
    value &&
    typeof value.updated === "string" &&
    typeof value.hero?.titleLine1?.da === "string" &&
    Array.isArray(value.pricing?.offers) &&
    value.pricing.offers.length > 0
  )
}

function offerTone(item) {
  if (!item || typeof item !== "object" || Array.isArray(item)) return null
  return typeof item.tone === "string" && item.tone !== "" ? item.tone : null
}

function isOfferList(current, fallback) {
  return (
    fallback.length > 0 &&
    fallback.every((item) => offerTone(item) !== null) &&
    current.every((item) => offerTone(item) !== null)
  )
}

function fillOfferList(current, fallback) {
  const byTone = new Map()
  for (const item of current) {
    const tone = offerTone(item)
    if (tone) byTone.set(tone, item)
  }

  const used = new Set()
  const merged = []
  for (const fallbackItem of fallback) {
    const tone = offerTone(fallbackItem)
    if (!tone) continue
    used.add(tone)
    const existing = byTone.get(tone)
    merged.push(existing ? fillMissing(existing, fallbackItem) : fallbackItem)
  }
  for (const item of current) {
    const tone = offerTone(item)
    if (tone && !used.has(tone)) merged.push(item)
  }
  return merged
}

function teacherName(person) {
  if (!person || typeof person !== "object" || Array.isArray(person)) return ""
  return typeof person.name === "string" ? person.name.trim() : ""
}

function teacherImage(person) {
  if (!person || typeof person !== "object" || Array.isArray(person)) return ""
  return typeof person.image === "string" ? person.image.trim() : ""
}

function isPlaceholderTeacherName(name) {
  return /^(underviser|teacher)\s+\d+$/iu.test(name)
}

function repoTeachersArePublishable(people) {
  return (
    Array.isArray(people) &&
    people.length > 0 &&
    people.every((person) => {
      const name = teacherName(person)
      return name !== "" && !isPlaceholderTeacherName(name) && teacherImage(person) !== ""
    })
  )
}

function productionTeachersNeedRepo(people) {
  if (!Array.isArray(people) || people.length === 0) return true
  return people.some((person) => {
    const name = teacherName(person)
    return name === "" || isPlaceholderTeacherName(name) || teacherImage(person) === ""
  })
}

function preferRepoHeroVideo(current, fallback) {
  const video = fallback?.hero?.video
  if (!current?.hero || typeof video !== "string" || video.trim() === "") return current
  return {
    ...current,
    hero: {
      ...current.hero,
      video,
    },
  }
}

function preferRepoTeachers(current, fallback) {
  const currentPeople = current?.teachers?.people
  const repoPeople = fallback?.teachers?.people
  if (!repoTeachersArePublishable(repoPeople)) return current
  if (!productionTeachersNeedRepo(currentPeople)) return current
  return {
    ...current,
    teachers: {
      ...current.teachers,
      people: repoPeople,
    },
  }
}

function orderTeachersLikeRepo(current, fallback) {
  const repoPeople = fallback?.teachers?.people
  const currentPeople = current?.teachers?.people
  if (!Array.isArray(repoPeople) || !Array.isArray(currentPeople) || !current?.teachers) return current
  const rank = new Map()
  repoPeople.forEach((person, index) => {
    const name = teacherName(person)
    if (name) rank.set(name.toLocaleLowerCase("da"), index)
  })
  if (rank.size === 0) return current
  const people = currentPeople
    .map((person, index) => ({ person, index }))
    .sort((a, b) => {
      const rankA = rank.get(teacherName(a.person).toLocaleLowerCase("da")) ?? 1000
      const rankB = rank.get(teacherName(b.person).toLocaleLowerCase("da")) ?? 1000
      return rankA - rankB || a.index - b.index
    })
    .map(({ person }) => person)
  return {
    ...current,
    teachers: {
      ...current.teachers,
      people,
    },
  }
}

function fillMissing(current, fallback) {
  if (Array.isArray(current) && Array.isArray(fallback)) {
    if (isOfferList(current, fallback)) return fillOfferList(current, fallback)
    return current.map((item, index) => {
      const fallbackItem = fallback[index]
      if (
        item &&
        fallbackItem &&
        typeof item === "object" &&
        typeof fallbackItem === "object" &&
        !Array.isArray(item) &&
        !Array.isArray(fallbackItem)
      ) {
        return fillMissing(item, fallbackItem)
      }
      return item
    })
  }
  if (!fallback || typeof fallback !== "object" || Array.isArray(fallback)) return current
  if (!current || typeof current !== "object" || Array.isArray(current)) return current
  const next = { ...current }
  for (const [key, value] of Object.entries(fallback)) {
    if (!(key in next)) next[key] = value
    else next[key] = fillMissing(next[key], value)
  }
  return preferRepoHeroVideo(orderTeachersLikeRepo(preferRepoTeachers(next, fallback), fallback), fallback)
}

export function mergePublishedContent(production, bundled) {
  return fillMissing(production, bundled)
}

function publish(json) {
  fs.writeFileSync(contentPath, json)
  fs.mkdirSync(path.dirname(defaultPath), { recursive: true })
  fs.writeFileSync(defaultPath, json)
}

const isDirectRun = process.argv[1] && import.meta.url === pathToFileURL(path.resolve(process.argv[1])).href

if (isDirectRun && !url) {
  if (required) throw new Error("CONTENT_URL is required for a CMS rebuild")
  publish(fs.readFileSync(contentPath, "utf8"))
  console.log("No CONTENT_URL set. Using the content saved in the repository.")
} else if (isDirectRun) {
  try {
    const response = await fetch(url, { headers: { Accept: "application/json" } })
    if (!response.ok) throw new Error(`Content request failed (${response.status})`)
    const data = await response.json()
    if (!isContent(data)) throw new Error("Content response did not match the page")
    const bundled = JSON.parse(fs.readFileSync(contentPath, "utf8"))
    const merged = fillMissing(data, bundled)
    publish(JSON.stringify(merged, null, 2) + "\n")
    console.log(`Fetched content updated at ${data.updated}`)
  } catch (error) {
    if (required) throw error
    console.warn(`${error.message}. Using the content saved in the repository.`)
    publish(fs.readFileSync(contentPath, "utf8"))
  }
}
