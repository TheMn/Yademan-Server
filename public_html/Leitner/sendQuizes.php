<?php
/**
 * Retrieves and sends a list of all quizzes.
 *
 * This script connects to the database, fetches all records from the `quizes`
 * table, and returns them as a JSON-encoded array of Quiz objects.
 *
 * @return void
 */
$connection = include 'Connection.php';

try {
    $connection->set_charset("utf8");
    $sql = "SELECT * FROM quizes";
    $res = $connection->query($sql);

    if ($res->num_rows) {
        $quizes = array();
        while ($row = $res->fetch_assoc()) {
            $quizes[] = new Quiz($row['name'], $row['date'], $row['list'], $row['enum']);
        }
        // Return the quizzes as a JSON array
        echo json_encode(array_values($quizes));
    }
} catch (Exception $e) {
    echo $e->getMessage();
}

/**
 * Represents a single quiz.
 */
class Quiz
{
    /**
     * The name of the quiz.
     *
     * @var string
     */
    public $name;

    /**
     * The date of the quiz.
     *
     * @var string
     */
    public $date;

    /**
     * A list associated with the quiz.
     *
     * @var string
     */
    public $list;

    /**
     * An enumeration or identifier for the quiz.
     *
     * @var string
     */
    public $enum;

    /**
     * Quiz constructor.
     *
     * @param string $name The name of the quiz.
     * @param string $date The date of the quiz.
     * @param string $list A list associated with the quiz.
     * @param string $enum An enumeration or identifier for the quiz.
     */
    function __construct($name, $date, $list, $enum)
    {
        $this->name = $name;
        $this->date = $date;
        $this->list = $list;
        $this->enum = $enum;
    }
}