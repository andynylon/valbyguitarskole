import raw from "@/data/content.json"

export type Localized = {
  da: string
  en: string
}

export type SiteContent = typeof raw

export const initialContent: SiteContent = raw

function offerTone(item: unknown): string | null {
  if (!item || typeof item !== "object" || Array.isArray(item)) return null
  const tone = (item as { tone?: unknown }).tone
  return typeof tone === "string" && tone !== "" ? tone : null
}

function isOfferList(current: unknown[], fallback: unknown[]): boolean {
  return (
    fallback.length > 0 &&
    fallback.every((item) => offerTone(item) !== null) &&
    current.every((item) => offerTone(item) !== null)
  )
}

function fillOfferList(current: unknown[], fallback: unknown[]): unknown[] {
  const byTone = new Map<string, unknown>()
  for (const item of current) {
    const tone = offerTone(item)
    if (tone) byTone.set(tone, item)
  }

  const used = new Set<string>()
  const merged: unknown[] = []
  for (const fallbackItem of fallback) {
    const tone = offerTone(fallbackItem)
    if (!tone) continue
    used.add(tone)
    const existing = byTone.get(tone)
    merged.push(existing ? fillMissingContent(existing, fallbackItem) : fallbackItem)
  }
  for (const item of current) {
    const tone = offerTone(item)
    if (tone && !used.has(tone)) merged.push(item)
  }
  return merged
}

function teacherName(person: unknown): string {
  if (!person || typeof person !== "object" || Array.isArray(person)) return ""
  const name = (person as { name?: unknown }).name
  return typeof name === "string" ? name.trim() : ""
}

function teacherImage(person: unknown): string {
  if (!person || typeof person !== "object" || Array.isArray(person)) return ""
  const image = (person as { image?: unknown }).image
  return typeof image === "string" ? image.trim() : ""
}

function isPlaceholderTeacherName(name: string): boolean {
  return /^(underviser|teacher)\s+\d+$/iu.test(name)
}

function repoTeachersArePublishable(people: unknown): people is unknown[] {
  return (
    Array.isArray(people) &&
    people.length > 0 &&
    people.every((person) => {
      const name = teacherName(person)
      return name !== "" && !isPlaceholderTeacherName(name) && teacherImage(person) !== ""
    })
  )
}

function productionTeachersNeedRepo(people: unknown): boolean {
  if (!Array.isArray(people) || people.length === 0) return true
  return people.some((person) => {
    const name = teacherName(person)
    return name === "" || isPlaceholderTeacherName(name) || teacherImage(person) === ""
  })
}

function preferRepoHeroVideo<T>(current: T, fallback: T): T {
  if (!current || typeof current !== "object" || Array.isArray(current)) return current
  if (!fallback || typeof fallback !== "object" || Array.isArray(fallback)) return current
  const currentRecord = current as Record<string, unknown>
  const fallbackRecord = fallback as Record<string, unknown>
  const currentHero = currentRecord.hero
  const fallbackHero = fallbackRecord.hero
  if (!currentHero || typeof currentHero !== "object" || Array.isArray(currentHero)) return current
  if (!fallbackHero || typeof fallbackHero !== "object" || Array.isArray(fallbackHero)) return current
  const video = (fallbackHero as { video?: unknown }).video
  if (typeof video !== "string" || video.trim() === "") return current
  return {
    ...currentRecord,
    hero: {
      ...(currentHero as Record<string, unknown>),
      video,
    },
  } as T
}

function preferRepoTeachers<T>(current: T, fallback: T): T {
  if (!current || typeof current !== "object" || Array.isArray(current)) return current
  if (!fallback || typeof fallback !== "object" || Array.isArray(fallback)) return current
  const currentRecord = current as Record<string, unknown>
  const fallbackRecord = fallback as Record<string, unknown>
  const currentTeachers = currentRecord.teachers
  const fallbackTeachers = fallbackRecord.teachers
  if (!currentTeachers || typeof currentTeachers !== "object" || Array.isArray(currentTeachers)) return current
  if (!fallbackTeachers || typeof fallbackTeachers !== "object" || Array.isArray(fallbackTeachers)) return current
  const repoPeople = (fallbackTeachers as { people?: unknown }).people
  const currentPeople = (currentTeachers as { people?: unknown }).people
  if (!repoTeachersArePublishable(repoPeople) || !productionTeachersNeedRepo(currentPeople)) return current
  return {
    ...currentRecord,
    teachers: {
      ...(currentTeachers as Record<string, unknown>),
      people: repoPeople,
    },
  } as T
}

function orderTeachersLikeRepo<T>(current: T, fallback: T): T {
  if (!current || typeof current !== "object" || Array.isArray(current)) return current
  if (!fallback || typeof fallback !== "object" || Array.isArray(fallback)) return current
  const currentRecord = current as Record<string, unknown>
  const fallbackRecord = fallback as Record<string, unknown>
  const currentTeachers = currentRecord.teachers
  const fallbackTeachers = fallbackRecord.teachers
  if (!currentTeachers || typeof currentTeachers !== "object" || Array.isArray(currentTeachers)) return current
  if (!fallbackTeachers || typeof fallbackTeachers !== "object" || Array.isArray(fallbackTeachers)) return current
  const repoPeople = (fallbackTeachers as { people?: unknown }).people
  const currentPeople = (currentTeachers as { people?: unknown }).people
  if (!Array.isArray(repoPeople) || !Array.isArray(currentPeople)) return current
  const rank = new Map<string, number>()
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
    ...currentRecord,
    teachers: {
      ...(currentTeachers as Record<string, unknown>),
      people,
    },
  } as T
}

export function fillMissingContent<T>(current: T, fallback: T): T {
  if (Array.isArray(current) && Array.isArray(fallback)) {
    if (isOfferList(current, fallback)) {
      return fillOfferList(current, fallback) as T
    }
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
        return fillMissingContent(item, fallbackItem)
      }
      return item
    }) as T
  }
  if (!fallback || typeof fallback !== "object" || Array.isArray(fallback)) return current
  if (!current || typeof current !== "object" || Array.isArray(current)) return current
  const next = { ...(current as Record<string, unknown>) }
  for (const [key, value] of Object.entries(fallback as Record<string, unknown>)) {
    if (!(key in next)) next[key] = value
    else next[key] = fillMissingContent(next[key], value)
  }
  return preferRepoHeroVideo(orderTeachersLikeRepo(preferRepoTeachers(next as T, fallback), fallback), fallback)
}

export function isSiteContent(value: unknown): value is SiteContent {
  if (!value || typeof value !== "object") return false
  const content = value as Partial<SiteContent>
  return (
    typeof content.updated === "string" &&
    typeof content.hero?.titleLine1?.da === "string" &&
    typeof content.hero?.titleLine1?.en === "string" &&
    Array.isArray(content.pricing?.offers) &&
    content.pricing.offers.length > 0
  )
}
