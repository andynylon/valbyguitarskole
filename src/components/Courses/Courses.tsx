import { useState } from "react"
import { useBooking } from "@/context/BookingContext"
import { useText } from "@/context/ContentContext"
import { useLanguage } from "@/context/LanguageContext"
import { Arrow } from "@/components/icons/Arrow"
import { BookingModal } from "@/components/BookingModal/BookingModal"
import { Contact } from "@/components/Contact/Contact"
import { Footer } from "@/components/Footer/Footer"
import { Header } from "@/components/Header/Header"
import "./Courses.scss"

export function CoursesPage() {
  const { content, tx } = useText()
  const { t } = useLanguage()
  const { openBooking } = useBooking()
  const courses = content.courses
  const [open, setOpen] = useState(0)

  return (
    <main id="top">
      <Header courses />
      <section className="courses-hero">
        <div>
          <p className="eyebrow">{tx(courses.eyebrow)}</p>
          <h1>
            {tx(courses.titleLine1)}
            <br />
            <em>{tx(courses.titleLine2)}</em>
          </h1>
          <p className="courses-intro">{tx(courses.intro)}</p>
        </div>
        <ul className="courses-facts">
          {courses.facts.map((fact) => (
            <li key={fact.da}>{tx(fact)}</li>
          ))}
        </ul>
      </section>
      <section className="courses section" id="kurser">
        <div className="course-list">
          {courses.list.map((course, index) => {
            const expanded = open === index
            const panelId = `course-panel-${index}`
            return (
              <article className={expanded ? "course is-open" : "course"} key={course.bookingName.da}>
                <h2>
                  <button
                    type="button"
                    className="course-summary"
                    aria-expanded={expanded}
                    aria-controls={panelId}
                    onClick={() => setOpen(expanded ? -1 : index)}
                  >
                    <span className="course-index" aria-hidden="true">
                      {String(index + 1).padStart(2, "0")}
                    </span>
                    <span className="course-heading">
                      <span className="course-title">{tx(course.title)}</span>
                      <span className="course-level">{tx(course.level)}</span>
                    </span>
                    <span className="course-toggle" aria-hidden="true">
                      {expanded ? t("Luk", "Close") : t("Læs mere", "Read more")}
                    </span>
                  </button>
                </h2>
                <div className="course-panel" id={panelId} hidden={!expanded}>
                  <div>
                    <p className="course-summary-text">{tx(course.summary)}</p>
                    <h3>{tx(courses.forLabel)}</h3>
                    <p>{tx(course.who)}</p>
                    <h3>{tx(courses.learnLabel)}</h3>
                    <ul>
                      {course.learn.map((point) => (
                        <li key={point.da}>{tx(point)}</li>
                      ))}
                    </ul>
                  </div>
                  <aside>
                    <p className="eyebrow">{tx(courses.practicalLabel)}</p>
                    <p>{tx(course.practical)}</p>
                    <button className="button" onClick={() => openBooking(tx(course.bookingName))}>
                      {tx(courses.signup)} <Arrow />
                    </button>
                  </aside>
                </div>
              </article>
            )
          })}
        </div>
      </section>
      <Contact />
      <Footer />
      <BookingModal />
    </main>
  )
}
